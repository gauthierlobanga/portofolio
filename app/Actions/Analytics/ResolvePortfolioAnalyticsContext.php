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

        $referrerHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $referrerHost = is_string($referrerHost) && $referrerHost !== ''
            ? Str::lower(Str::after($referrerHost, 'www.'))
            : null;

        $currentHost = parse_url($request->getSchemeAndHttpHost(), PHP_URL_HOST);
        $currentHost = is_string($currentHost) ? Str::lower(Str::after($currentHost, 'www.')) : null;
        $socialNetwork = $this->socialNetworkForHost($referrerHost);

        $trafficSource = match (true) {
            $referrerHost === null => 'direct',
            $referrerHost === $currentHost => 'internal',
            $socialNetwork !== null => 'social',
            $this->isSearchEngineHost($referrerHost) => 'search',
            default => 'referral',
        };

        $user = $request->user();

        return [
            'platform' => $platform,
            'device_type' => $deviceType,
            'traffic_source' => $trafficSource,
            'social_network' => $socialNetwork,
            'referrer_host' => $referrerHost,
            'route_name' => $request->route()?->getName(),
            'account_hash' => $user
                ? hash_hmac('sha256', 'account:'.$user->getAuthIdentifier(), (string) config('app.key'))
                : null,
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
