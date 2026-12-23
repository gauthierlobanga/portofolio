<?php

namespace App\Actions\Analytics;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResolvePortfolioAnalyticsContext
{
    /**
     * @return array{
     *     platform: string,
     *     device_type: string,
     *     browser: string,
     *     traffic_source: string,
     *     social_network: ?string,
     *     referrer_host: ?string,
     *     route_name: ?string,
     *     account_hash: ?string
     * }
     */
    public function __invoke(Request $request): array
    {
        $userAgent = Str::lower((string) $request->userAgent());
        $platform = match (true) {
            Str::contains($userAgent, 'cros') => 'chromeos',
            Str::contains($userAgent, 'android') => 'android',
            Str::contains($userAgent, ['iphone', 'ipad', 'ipod']) => 'ios',
            Str::contains($userAgent, 'windows') => 'windows',
            Str::contains($userAgent, ['macintosh', 'mac os x']) => 'macos',
            Str::contains($userAgent, ['linux', 'x11']) => 'linux',
            default => 'other',
        };

        $deviceType = match (true) {
            Str::contains($userAgent, ['bot', 'crawler', 'spider', 'slurp', 'headless']) => 'bot',
            Str::contains($userAgent, ['ipad', 'tablet', 'playbook', 'silk/'])
                || (Str::contains($userAgent, ['macintosh', 'mac os x']) && Str::contains($userAgent, 'mobile'))
                || (Str::contains($userAgent, 'android') && ! Str::contains($userAgent, 'mobile')) => 'tablet',
            Str::contains($userAgent, ['mobile', 'iphone', 'ipod', 'windows phone']) => 'mobile',
            $userAgent !== '' => 'desktop',
            default => 'unknown',
        };

        $browser = match (true) {
            Str::contains($userAgent, ['edg/', 'edga/', 'edgios/', 'edge/']) => 'edge',
            Str::contains($userAgent, ['opr/', 'opera']) => 'opera',
            Str::contains($userAgent, ['firefox/', 'fxios/', 'fennec/']) => 'firefox',
            Str::contains($userAgent, ['chrome/', 'crios/']) => 'chrome',
            Str::contains($userAgent, 'safari/') => 'safari',
            default => 'other',
        };

        $referrerHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $referrerHost = is_string($referrerHost) && $referrerHost !== ''
            ? Str::lower(Str::after($referrerHost, 'www.'))
            : null;

        $currentHost = parse_url($request->getSchemeAndHttpHost(), PHP_URL_HOST);
        $currentHost = is_string($currentHost) ? Str::lower(Str::after($currentHost, 'www.')) : null;
        $attribution = $this->resolveTrafficAttribution($request, $referrerHost, $currentHost);

        $user = $request->user();

        return [
            'platform' => $platform,
            'device_type' => $deviceType,
            'browser' => $browser,
            'traffic_source' => $attribution['traffic_source'],
            'social_network' => $attribution['social_network'],
            'referrer_host' => $attribution['referrer_host'],
            'route_name' => $request->route()?->getName(),
            'account_hash' => $user
                ? hash_hmac('sha256', 'account:'.$user->getAuthIdentifier(), (string) config('app.key'))
                : null,
        ];
    }

    /**
     * @return array{traffic_source: string, social_network: ?string, referrer_host: ?string}
     */
    private function resolveTrafficAttribution(Request $request, ?string $referrerHost, ?string $currentHost): array
    {
        $utmSource = $request->query('utm_source');
        $networkFromCampaign = is_string($utmSource) ? $this->socialNetworkForSource($utmSource) : null;
        $campaignSource = is_string($utmSource) && trim($utmSource) !== '' ? 'referral' : null;
        $isExternalReferrer = $referrerHost !== null && $referrerHost !== $currentHost;
        $networkFromReferrer = $isExternalReferrer ? $this->socialNetworkForHost($referrerHost) : null;
        $networkFromInAppBrowser = $this->socialNetworkForInAppBrowser((string) $request->userAgent());

        $currentAttribution = match (true) {
            $networkFromCampaign !== null => [
                'traffic_source' => 'social',
                'social_network' => $networkFromCampaign,
                'referrer_host' => $isExternalReferrer ? $referrerHost : null,
            ],
            $campaignSource === null && ! $isExternalReferrer && $networkFromInAppBrowser !== null => [
                'traffic_source' => 'social',
                'social_network' => $networkFromInAppBrowser,
                'referrer_host' => null,
            ],
            $campaignSource !== null => [
                'traffic_source' => $campaignSource,
                'social_network' => null,
                'referrer_host' => $isExternalReferrer ? $referrerHost : null,
            ],
            $referrerHost === null => null,
            $referrerHost === $currentHost => null,
            $networkFromReferrer !== null => [
                'traffic_source' => 'social',
                'social_network' => $networkFromReferrer,
                'referrer_host' => $referrerHost,
            ],
            $this->isSearchEngineHost($referrerHost) => [
                'traffic_source' => 'search',
                'social_network' => null,
                'referrer_host' => $referrerHost,
            ],
            default => [
                'traffic_source' => 'referral',
                'social_network' => null,
                'referrer_host' => $referrerHost,
            ],
        };

        if ($currentAttribution !== null) {
            if ($request->hasSession()) {
                $request->session()->put('portfolio_analytics_acquisition', [
                    ...$currentAttribution,
                    'recorded_at' => now()->timestamp,
                ]);
            }

            return $currentAttribution;
        }

        $storedAttribution = $request->hasSession()
            ? $request->session()->get('portfolio_analytics_acquisition')
            : null;

        if (is_array($storedAttribution)
            && is_numeric($storedAttribution['recorded_at'] ?? null)
            && (int) $storedAttribution['recorded_at'] >= now()->subMinutes(30)->timestamp
            && in_array($storedAttribution['traffic_source'] ?? null, ['social', 'search', 'referral'], true)) {
            return [
                'traffic_source' => $storedAttribution['traffic_source'],
                'social_network' => is_string($storedAttribution['social_network'] ?? null)
                    ? $storedAttribution['social_network']
                    : null,
                'referrer_host' => is_string($storedAttribution['referrer_host'] ?? null)
                    ? $storedAttribution['referrer_host']
                    : null,
            ];
        }

        return [
            'traffic_source' => 'direct',
            'social_network' => null,
            'referrer_host' => null,
        ];
    }

    private function socialNetworkForHost(?string $host): ?string
    {
        if ($host === null) {
            return null;
        }

        $networks = [
            'facebook.com' => 'facebook',
            'fb.com' => 'facebook',
            'instagram.com' => 'instagram',
            'linkedin.com' => 'linkedin',
            'x.com' => 'x',
            'twitter.com' => 'x',
            't.co' => 'x',
            'tiktok.com' => 'tiktok',
            'youtube.com' => 'youtube',
            'youtu.be' => 'youtube',
            'whatsapp.com' => 'whatsapp',
            'pinterest.com' => 'pinterest',
            'reddit.com' => 'reddit',
            'discord.com' => 'discord',
            'threads.net' => 'threads',
        ];

        foreach ($networks as $domain => $network) {
            if ($host === $domain || Str::endsWith($host, '.'.$domain)) {
                return $network;
            }
        }

        return null;
    }

    private function socialNetworkForSource(string $source): ?string
    {
        $source = Str::lower(trim($source));
        $sourceHost = parse_url(str_contains($source, '://') ? $source : 'https://'.$source, PHP_URL_HOST);
        $normalizedHost = is_string($sourceHost) ? Str::lower(Str::after($sourceHost, 'www.')) : null;

        $aliases = [
            'fb' => 'facebook',
            'facebook' => 'facebook',
            'meta' => 'facebook',
            'ig' => 'instagram',
            'instagram' => 'instagram',
            'linkedin' => 'linkedin',
            'twitter' => 'x',
            'x' => 'x',
            'tiktok' => 'tiktok',
            'youtube' => 'youtube',
            'whatsapp' => 'whatsapp',
            'pinterest' => 'pinterest',
            'reddit' => 'reddit',
            'discord' => 'discord',
            'threads' => 'threads',
        ];

        return $aliases[$source]
            ?? ($normalizedHost !== null ? $this->socialNetworkForHost($normalizedHost) : null);
    }

    private function socialNetworkForInAppBrowser(string $userAgent): ?string
    {
        $userAgent = Str::lower($userAgent);

        return match (true) {
            Str::contains($userAgent, ['fban', 'fbav', 'fb_iab']) => 'facebook',
            Str::contains($userAgent, 'instagram') => 'instagram',
            Str::contains($userAgent, ['linkedinapp', 'linkedin app']) => 'linkedin',
            Str::contains($userAgent, ['musical_ly', 'tiktok']) => 'tiktok',
            Str::contains($userAgent, 'whatsapp') => 'whatsapp',
            default => null,
        };
    }

    private function isSearchEngineHost(string $host): bool
    {
        foreach (['google.', 'bing.', 'duckduckgo.', 'search.yahoo.', 'ecosia.', 'yandex.', 'baidu.'] as $pattern) {
            if (Str::contains($host, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
