<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class WebRiskUrlReputation
{
    private const MAX_URLS_PER_CONTENT = 5;

    private const CACHE_MINUTES = 60;

    /**
     * @param  array<string, string|null>  $contentFields
     */
    public function assertContentLinksAreSafe(array $contentFields, bool $omitQueryAndFragment = false): void
    {
        if (! (bool) config('services.web_risk.enabled', false)) {
            return;
        }

        $urlsByField = [];
        $uniqueUrls = [];

        foreach ($contentFields as $field => $content) {
            if (! is_string($content) || trim($content) === '') {
                continue;
            }

            foreach ($this->extractUrls($content, $omitQueryAndFragment) as $url) {
                $urlsByField[$field][$url] = true;
                $uniqueUrls[$url] = true;

                if (count($uniqueUrls) > self::MAX_URLS_PER_CONTENT) {
                    throw ValidationException::withMessages([
                        $field => __('Limitez une publication à :count liens externes pour permettre leur vérification.', ['count' => self::MAX_URLS_PER_CONTENT]),
                    ]);
                }
            }
        }

        if ($urlsByField === []) {
            return;
        }

        $apiKey = $this->apiKey();

        if ($apiKey === null) {
            $this->throwUnavailable($urlsByField);
        }

        $errors = [];

        foreach ($urlsByField as $field => $urls) {
            foreach (array_keys($urls) as $url) {
                $isSafe = Cache::remember(
                    'url-reputation:web-risk:'.hash('sha256', $url),
                    now()->addMinutes(self::CACHE_MINUTES),
                    fn (): ?bool => $this->lookup($url, $apiKey),
                );

                if ($isSafe === true) {
                    continue;
                }

                $errors[$field] = $isSafe === false
                    ? __('Un lien de ce contenu est signalé comme dangereux. Retirez-le avant de publier.')
                    : __('La vérification des liens est momentanément indisponible. Réessayez plus tard.');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array<int, string> */
    private function extractUrls(string $content, bool $omitQueryAndFragment = false): array
    {
        preg_match_all('~https?://[^\s<>"\']+~iu', $content, $matches);

        return collect($matches[0] ?? [])
            ->map(fn (string $url): ?string => $this->normalizeUrl($url, $omitQueryAndFragment))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeUrl(string $url, bool $omitQueryAndFragment = false): ?string
    {
        $url = rtrim(trim($url), '.,!?;:)]}»');
        $parts = parse_url($url);

        if (! is_array($parts)
            || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || ! is_string($parts['host'] ?? null)
            || $parts['host'] === ''
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return null;
        }

        return $omitQueryAndFragment
            ? substr($url, 0, strcspn($url, '?#'))
            : $url;
    }

    private function apiKey(): ?string
    {
        $key = config('services.web_risk.runtime_api_key') ?: config('services.web_risk.api_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    private function lookup(string $url, string $apiKey): ?bool
    {
        $endpoint = (string) config('services.web_risk.endpoint');

        if ($endpoint === '') {
            return null;
        }

        $actorId = Auth::id();
        $actorKey = $actorId !== null
            ? 'user:'.(string) $actorId
            : 'ip:'.hash('sha256', (string) request()->ip());
        $userLimit = max(1, (int) config('services.web_risk.user_requests_per_minute', 30));
        $globalLimit = max(1, (int) config('services.web_risk.requests_per_minute', 300));

        if (RateLimiter::tooManyAttempts('web-risk:'.$actorKey, $userLimit)
            || RateLimiter::tooManyAttempts('web-risk:global', $globalLimit)) {
            return null;
        }

        RateLimiter::hit('web-risk:'.$actorKey, 60);
        RateLimiter::hit('web-risk:global', 60);

        $query = http_build_query([
            'key' => $apiKey,
            'uri' => $url,
        ], '', '&', PHP_QUERY_RFC3986);

        foreach (['MALWARE', 'SOCIAL_ENGINEERING', 'SOCIAL_ENGINEERING_EXTENDED_COVERAGE', 'UNWANTED_SOFTWARE'] as $threatType) {
            $query .= '&threatTypes='.rawurlencode($threatType);
        }

        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->withOptions(['allow_redirects' => false])
                ->get(rtrim($endpoint, '?').'?'.$query);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();

            return is_array($payload) && ! isset($payload['threat']);
        } catch (Throwable) {
            return null;
        }
    }

    /** @param array<string, array<string, bool>> $urlsByField */
    private function throwUnavailable(array $urlsByField): never
    {
        $errors = [];

        foreach (array_keys($urlsByField) as $field) {
            $errors[$field] = __('La protection anti-hameçonnage n’est pas configurée. Les liens externes ne peuvent pas être publiés pour le moment.');
        }

        throw ValidationException::withMessages($errors);
    }
}
