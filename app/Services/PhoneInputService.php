<?php

namespace App\Services;

use Flux\Flux;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

class PhoneInputService
{
    /**
     * Return active country options for the shared phone selector.
     *
     * @return list<array{iso2: string, name: string, calling_code: string, flag_url: ?string}>
     */
    public function countries(): array
    {
        return DB::table('countries')
            ->where('status', 1)
            ->whereNotNull('phone_code')
            ->where('phone_code', '<>', '')
            ->orderBy('name')
            ->get(['iso2', 'name', 'phone_code'])
            ->map(static function (object $country): array {
                $iso2 = mb_strtoupper((string) $country->iso2);

                return [
                    'iso2' => $iso2,
                    'name' => (string) $country->name,
                    'calling_code' => '+'.ltrim(trim((string) $country->phone_code), '+'),
                    'flag_url' => Flux::flagUrl($iso2),
                ];
            })
            ->values()
            ->all();
    }

    public function defaultCountry(?string $country = null): string
    {
        $activeCountries = DB::table('countries')
            ->where('status', 1)
            ->whereNotNull('phone_code')
            ->where('phone_code', '<>', '')
            ->orderBy('iso2')
            ->pluck('iso2')
            ->map(static fn (string $iso2): string => mb_strtoupper($iso2))
            ->all();

        $country = mb_strtoupper(trim((string) $country));

        if ($country !== '' && in_array($country, $activeCountries, true)) {
            return $country;
        }

        if (in_array('CD', $activeCountries, true)) {
            return 'CD';
        }

        return $activeCountries[0] ?? 'CD';
    }

    /**
     * Split a saved number into a national display value and its country.
     *
     * @return array{number: string, country: string}
     */
    public function split(?string $number, ?string $fallbackCountry = null): array
    {
        $fallbackCountry = $this->defaultCountry($fallbackCountry);
        $number = trim((string) $number);

        if ($number === '') {
            return ['number' => '', 'country' => $fallbackCountry];
        }

        try {
            $phoneNumber = new PhoneNumber($number, $fallbackCountry);
            $country = $phoneNumber->getCountry();

            if (is_string($country) && PhoneNumber::isValidCountry($country)) {
                return [
                    'number' => $phoneNumber->formatNational(),
                    'country' => mb_strtoupper($country),
                ];
            }
        } catch (Throwable) {
        }

        return ['number' => $number, 'country' => $fallbackCountry];
    }

    public function normalize(?string $number, ?string $country): ?string
    {
        $number = trim((string) $number);

        if ($number === '') {
            return null;
        }

        return (new PhoneNumber($number, $this->defaultCountry($country)))->formatE164();
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    public function countryRules(string $numberField): array
    {
        return [
            'exclude_without:'.$numberField,
            'required',
            'string',
            'size:2',
            Rule::exists('countries', 'iso2')->where('status', 1),
        ];
    }
}
