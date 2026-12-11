<?php

namespace App\Services;

use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Nnjeim\World\Models\City;
use Nnjeim\World\Models\Country;
use Nnjeim\World\World;
use Throwable;

class WorldLocationService
{
    /**
     * Return all active countries with ISO2 code, display name, and flag URL.
     *
     * @return list<array{id: int, iso2: string, name: string, phone_code: string, flag_url: ?string}>
     */
    public function countries(): array
    {
        try {
            if (! Schema::hasTable(config('world.migrations.countries.table_name', 'countries'))) {
                return [];
            }

            $cached = Cache::get('world.location.countries.v1');
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }

            $countries = Country::query()
                ->where('status', 1)
                ->orderBy('name')
                ->get(['id', 'iso2', 'name', 'phone_code'])
                ->map(static function (Country $country): array {
                    $iso2 = mb_strtoupper((string) $country->iso2);

                    return [
                        'id' => (int) $country->getKey(),
                        'iso2' => $iso2,
                        'name' => (string) $country->name,
                        'phone_code' => '+'.ltrim(trim((string) ($country->phone_code ?? '')), '+'),
                        'flag_url' => Flux::flagUrl($iso2),
                    ];
                })
                ->values()
                ->all();

            if ($countries !== []) {
                Cache::put('world.location.countries.v1', $countries, now()->addHours(12));
            }

            return $countries;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Resolve a country model from an ISO2 code, numeric ID, or name.
     */
    public function resolveCountry(?string $country): ?Country
    {
        $value = trim((string) $country);
        if ($value === '') {
            return null;
        }

        try {
            if (! Schema::hasTable(config('world.migrations.countries.table_name', 'countries'))) {
                return null;
            }

            if (ctype_digit($value)) {
                return Country::query()->where('status', 1)->find((int) $value);
            }

            if (mb_strlen($value) === 2) {
                $byIso = Country::query()
                    ->where('status', 1)
                    ->whereRaw('UPPER(iso2) = ?', [mb_strtoupper($value)])
                    ->first();

                if ($byIso instanceof Country) {
                    return $byIso;
                }
            }

            $exact = Country::query()
                ->where('status', 1)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                ->first();

            if ($exact instanceof Country) {
                return $exact;
            }

            return Country::query()
                ->where('status', 1)
                ->where('name', 'like', '%'.$value.'%')
                ->orderByRaw('LENGTH(name) ASC')
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Return matching cities for a given country identifier and optional search string.
     *
     * @return list<array{id: int, name: string}>
     */
    public function citiesForCountry(?string $countryIdentifier, string $search = '', int $limit = 60): array
    {
        $country = $this->resolveCountry($countryIdentifier);
        if (! $country instanceof Country) {
            return [];
        }

        try {
            if (! Schema::hasTable(config('world.migrations.cities.table_name', 'cities'))) {
                return [];
            }

            $term = trim($search);
            $safeLimit = max(1, min(100, $limit));
            $cacheKey = 'world.location.cities.v1.'.$country->getKey().'.'.md5(mb_strtolower($term).'|'.$safeLimit);

            return Cache::remember($cacheKey, now()->addHours(6), static function () use ($country, $term, $safeLimit): array {
                $query = City::query()
                    ->where('country_id', $country->getKey())
                    ->select(['id', 'name']);

                if ($term !== '') {
                    $escaped = addcslashes($term, '%_\\');
                    $query->where('name', 'like', '%'.$escaped.'%')
                        ->orderByRaw('CASE WHEN LOWER(name) LIKE ? THEN 0 ELSE 1 END', [mb_strtolower($escaped).'%']);
                }

                return $query
                    ->orderBy('name')
                    ->limit($safeLimit)
                    ->get()
                    ->unique(static fn (City $city): string => mb_strtolower((string) $city->name))
                    ->map(static fn (City $city): array => [
                        'id' => (int) $city->getKey(),
                        'name' => (string) $city->name,
                    ])
                    ->values()
                    ->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Check whether a city name exists in the given country.
     */
    public function cityBelongsToCountry(?string $cityName, ?string $countryIdentifier): bool
    {
        $city = trim((string) $cityName);
        if ($city === '') {
            return false;
        }

        $country = $this->resolveCountry($countryIdentifier);
        if (! $country instanceof Country) {
            return false;
        }

        try {
            if (! Schema::hasTable(config('world.migrations.cities.table_name', 'cities'))) {
                return false;
            }

            return City::query()
                ->where('country_id', $country->getKey())
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($city)])
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Detect the visitor's country and city using nnjeim/world geolocation with safe fallbacks.
     *
     * @return array{country_iso2: string, country_name: string, city_name: ?string}
     */
    public function detectLocation(?string $ip = null, ?string $preferredCountry = null): array
    {
        $sessionCountry = session('country');
        $sessionCity = session('city');

        if (is_string($sessionCountry) && trim($sessionCountry) !== '') {
            $resolved = $this->resolveCountry($sessionCountry);

            return [
                'country_iso2' => $resolved ? mb_strtoupper((string) $resolved->iso2) : mb_strtoupper(trim($sessionCountry)),
                'country_name' => $resolved ? (string) $resolved->name : trim($sessionCountry),
                'city_name' => is_string($sessionCity) && trim($sessionCity) !== '' ? trim($sessionCity) : null,
            ];
        }

        $geo = $this->geolocateWithWorld($ip);

        $countryCandidate = $geo['country_code']
            ?? $geo['country_name']
            ?? $preferredCountry
            ?? app(PhoneInputService::class)->defaultCountry();

        $country = $this->resolveCountry(is_string($countryCandidate) ? $countryCandidate : null)
            ?? $this->resolveCountry(app(PhoneInputService::class)->defaultCountry());

        $countryIso2 = $country
            ? mb_strtoupper((string) $country->iso2)
            : mb_strtoupper((string) ($geo['country_code'] ?? $preferredCountry ?? 'CD'));
        $countryName = $country
            ? (string) $country->name
            : (string) ($geo['country_name'] ?? '');

        $cityName = null;
        $rawCity = isset($geo['city_name']) && is_string($geo['city_name']) ? trim($geo['city_name']) : '';
        if ($rawCity !== '') {
            $cityName = $this->matchCityName($country, $rawCity) ?? $rawCity;
        }

        if ($countryIso2 !== '') {
            session(['country' => $countryIso2]);
        }

        if ($cityName !== null) {
            session(['city' => $cityName]);
        }

        return [
            'country_iso2' => $countryIso2,
            'country_name' => $countryName,
            'city_name' => $cityName,
        ];
    }

    /**
     * @return array{country_code?: ?string, country_name?: ?string, city_name?: ?string}
     */
    protected function geolocateWithWorld(?string $ip = null): array
    {
        try {
            $args = filled($ip) ? ['ip' => $ip] : [];
            $action = World::geolocate($args);

            if ($action->success && ! empty($action->data)) {
                $data = is_array($action->data) ? $action->data : $action->data->toArray();

                return [
                    'country_code' => $data['country_code'] ?? null,
                    'country_name' => $data['country_name'] ?? null,
                    'city_name' => $data['city_name'] ?? null,
                ];
            }
        } catch (Throwable) {
        }

        if (app()->runningUnitTests() || ! config('world.geolocate.fallback_api', true)) {
            return [];
        }

        $targetIp = trim((string) ($ip ?: request()->ip()));
        if ($targetIp === '' || filter_var($targetIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            try {
                return Cache::remember('world.location.localhost_geoip', now()->addHour(), static function (): array {
                    $response = Http::timeout(2)->get('http://ip-api.com/json', [
                        'fields' => 'status,country,countryCode,city',
                    ]);

                    if (! $response->successful()) {
                        return [];
                    }

                    $json = $response->json();
                    if (($json['status'] ?? '') !== 'success') {
                        return [];
                    }

                    return [
                        'country_code' => $json['countryCode'] ?? null,
                        'country_name' => $json['country'] ?? null,
                        'city_name' => $json['city'] ?? null,
                    ];
                });
            } catch (Throwable) {
                return [];
            }
        }

        return [];
    }

    protected function matchCityName(?Country $country, string $rawCity): ?string
    {
        if (! $country instanceof Country) {
            return null;
        }

        try {
            if (! Schema::hasTable(config('world.migrations.cities.table_name', 'cities'))) {
                return null;
            }

            $exact = City::query()
                ->where('country_id', $country->getKey())
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($rawCity)])
                ->value('name');

            if (is_string($exact) && $exact !== '') {
                return $exact;
            }

            $similar = City::query()
                ->where('country_id', $country->getKey())
                ->where('name', 'like', addcslashes($rawCity, '%_\\').'%')
                ->orderByRaw('LENGTH(name) ASC')
                ->value('name');

            return is_string($similar) && $similar !== '' ? $similar : null;
        } catch (Throwable) {
            return null;
        }
    }
}
