<?php

namespace App\Actions\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * @phpstan-type SearchConsoleMetric array{clicks: int, impressions: int, ctr: float, position: float}
 * @phpstan-type SearchConsoleDailyMetric array{date: string, label: string, clicks: int, impressions: int, ctr: float, position: float}
 * @phpstan-type SearchConsoleDimensionMetric array{label: string, clicks: int, impressions: int, ctr: float, position: float}
 * @phpstan-type SearchConsoleReport array{
 *     status: 'unconfigured'|'connected'|'error',
 *     siteUrl: string|null,
 *     periodLabel: string,
 *     rangeLabel: string,
 *     metrics: SearchConsoleMetric,
 *     daily: list<SearchConsoleDailyMetric>,
 *     chart: array{labels: list<string>, series: list<array<string, mixed>>, axes: list<array<string, mixed>>},
 *     dimensions: array<string, list<SearchConsoleDimensionMetric>>,
 *     errorMessage: string|null
 * }
 */
class BuildGoogleSearchConsoleReport
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const API_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private const API_URL = 'https://searchconsole.googleapis.com/webmasters/v3/sites/';

    /**
     * @return SearchConsoleReport
     */
    public function __invoke(string $period = '30d'): array
    {
        $period = in_array($period, ['24h', '7d', '30d', '90d'], true) ? $period : '30d';
        $siteUrl = trim((string) config('services.google_search_console.site_url'));
        $clientEmail = trim((string) config('services.google_search_console.client_email'));
        $privateKey = trim((string) config('services.google_search_console.private_key'));
        $dateRange = $this->dateRange($period);

        if ($siteUrl === '' || $clientEmail === '' || $privateKey === '') {
            return $this->emptyReport('unconfigured', $siteUrl ?: null, $dateRange['label']);
        }

        $cacheKey = 'google-search-console:report:'.hash('sha256', $siteUrl.'|'.$dateRange['start'].'|'.$dateRange['end']);

        try {
            return Cache::remember($cacheKey, now()->addHours(6), function () use ($siteUrl, $clientEmail, $privateKey, $dateRange): array {
                return $this->fetchReport($siteUrl, $clientEmail, $privateKey, $dateRange);
            });
        } catch (Throwable $exception) {
            Log::warning('Impossible de charger les métriques Google Search Console.', [
                'exception' => $exception::class,
            ]);

            return $this->emptyReport('error', $siteUrl, $dateRange['label']);
        }
    }

    /**
     * @param  array{start: string, end: string, label: string, days: int, period_label: string}  $dateRange
     * @return SearchConsoleReport
     */
    private function fetchReport(string $siteUrl, string $clientEmail, string $privateKey, array $dateRange): array
    {
        $accessToken = $this->accessToken($clientEmail, $privateKey);
        $endpoint = self::API_URL.rawurlencode($siteUrl).'/searchAnalytics/query';
        $definitions = [
            'summary' => [],
            'daily' => ['date'],
            'queries' => ['query'],
            'pages' => ['page'],
            'countries' => ['country'],
            'devices' => ['device'],
            'appearance' => ['searchAppearance'],
        ];
        $responses = Http::pool(function (Pool $pool) use ($definitions, $accessToken, $endpoint, $dateRange): array {
            $requests = [];

            foreach ($definitions as $name => $dimensions) {
                $requests[$name] = $pool->as($name)
                    ->withToken($accessToken)
                    ->acceptJson()
                    ->timeout(15)
                    ->post($endpoint, [
                        'startDate' => $dateRange['start'],
                        'endDate' => $dateRange['end'],
                        'dimensions' => $dimensions,
                        'dataState' => 'final',
                        'rowLimit' => $name === 'daily' ? 100 : 10,
                    ]);
            }

            return $requests;
        }, concurrency: 7);

        $rows = [];

        foreach ($definitions as $name => $dimensions) {
            $response = $responses[$name] ?? null;

            if (! $response instanceof Response) {
                throw new RuntimeException('Google Search Console request failed for '.$name.'.');
            }

            if ($response->failed()) {
                throw new RequestException($response);
            }

            $responseRows = $response->json('rows');
            $rows[$name] = is_array($responseRows) ? $responseRows : [];
        }

        $summary = $this->metricRow($rows['summary'][0] ?? []);
        $dailyByDate = collect($rows['daily'])
            ->map(fn (array $row): array => $this->metricRow($row))
            ->keyBy(fn (array $row): string => (string) ($row['keys'][0] ?? ''));
        $daily = [];
        $start = CarbonImmutable::parse($dateRange['start']);

        for ($index = 0; $index < $dateRange['days']; $index++) {
            $date = $start->addDays($index);
            $metrics = $dailyByDate->get($date->toDateString(), []);
            $daily[] = [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('d M'),
                'clicks' => $metrics['clicks'] ?? 0,
                'impressions' => $metrics['impressions'] ?? 0,
                'ctr' => $metrics['ctr'] ?? 0.0,
                'position' => $metrics['position'] ?? 0.0,
            ];
        }

        $dimensions = [];

        foreach (['queries', 'pages', 'countries', 'devices', 'appearance'] as $name) {
            $dimensions[$name] = array_values(array_map(function (array $row): array {
                $metric = $this->metricRow($row);

                return [
                    'label' => (string) ($metric['keys'][0] ?? '—'),
                    'clicks' => $metric['clicks'],
                    'impressions' => $metric['impressions'],
                    'ctr' => $metric['ctr'],
                    'position' => $metric['position'],
                ];
            }, $rows[$name]));
        }

        return [
            'status' => 'connected',
            'siteUrl' => $siteUrl,
            'periodLabel' => $dateRange['period_label'],
            'rangeLabel' => $dateRange['label'],
            'metrics' => [
                'clicks' => $summary['clicks'],
                'impressions' => $summary['impressions'],
                'ctr' => $summary['ctr'],
                'position' => $summary['position'],
            ],
            'daily' => $daily,
            'chart' => $this->chartData($daily),
            'dimensions' => $dimensions,
            'errorMessage' => null,
        ];
    }

    private function accessToken(string $clientEmail, string $privateKey): string
    {
        $cacheKey = 'google-search-console:access-token:'.hash('sha256', $clientEmail);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($clientEmail, $privateKey): string {
            $issuedAt = now()->getTimestamp();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $clientEmail,
                'scope' => self::API_SCOPE,
                'aud' => self::TOKEN_URL,
                'iat' => $issuedAt,
                'exp' => $issuedAt + 3600,
            ], JSON_THROW_ON_ERROR));
            $unsignedToken = $header.'.'.$claims;
            $normalizedKey = str_replace('\\n', "\n", $privateKey);
            $signature = '';

            if (! openssl_sign($unsignedToken, $signature, $normalizedKey, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Google service-account key cannot sign the assertion.');
            }

            $assertion = $unsignedToken.'.'.$this->base64UrlEncode($signature);
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(10)
                ->post(self::TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $assertion,
                ]);

            if ($response->failed() || ! is_string($response->json('access_token'))) {
                throw new RuntimeException('Google OAuth token request failed.');
            }

            return $response->json('access_token');
        });
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{keys: list<string>, clicks: int, impressions: int, ctr: float, position: float}
     */
    private function metricRow(array $row): array
    {
        return [
            'keys' => array_values(array_map('strval', is_array($row['keys'] ?? null) ? $row['keys'] : [])),
            'clicks' => max(0, (int) round((float) ($row['clicks'] ?? 0))),
            'impressions' => max(0, (int) round((float) ($row['impressions'] ?? 0))),
            'ctr' => round((float) ($row['ctr'] ?? 0) * 100, 1),
            'position' => round((float) ($row['position'] ?? 0), 1),
        ];
    }

    /**
     * @param  list<array{date: string, label: string, clicks: int, impressions: int, ctr: float, position: float}>  $daily
     * @return array{labels: list<string>, series: list<array<string, mixed>>, axes: list<array<string, mixed>>}
     */
    private function chartData(array $daily): array
    {
        return [
            'labels' => array_column($daily, 'label'),
            'series' => [
                ['label' => 'Clics', 'data' => array_column($daily, 'clicks'), 'color' => '#4285f4', 'axisId' => 'y', 'fill' => false],
                ['label' => 'Impressions', 'data' => array_column($daily, 'impressions'), 'color' => '#673ab7', 'axisId' => 'y1', 'fill' => false],
                ['label' => 'CTR', 'data' => array_column($daily, 'ctr'), 'color' => '#00897b', 'axisId' => 'y2', 'unit' => ' %', 'fill' => false],
                ['label' => 'Position moyenne', 'data' => array_column($daily, 'position'), 'color' => '#ef6c00', 'axisId' => 'y3', 'fill' => false],
            ],
            'axes' => [
                ['id' => 'y1', 'display' => false],
                ['id' => 'y2', 'display' => false],
                ['id' => 'y3', 'display' => false],
            ],
        ];
    }

    /**
     * @return array{start: string, end: string, label: string, days: int, period_label: string}
     */
    private function dateRange(string $period): array
    {
        $days = match ($period) {
            '24h' => 1,
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };
        $periodLabel = match ($period) {
            '24h' => 'Dernier jour complet disponible',
            '7d' => '7 derniers jours',
            '90d' => '90 derniers jours',
            default => '30 derniers jours',
        };
        $end = CarbonImmutable::now('UTC')->subDays(3)->startOfDay();
        $start = $end->subDays($days - 1);

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'label' => $start->format('d/m/Y').' – '.$end->format('d/m/Y'),
            'days' => $days,
            'period_label' => $periodLabel,
        ];
    }

    /**
     * @param  'unconfigured'|'error'  $status
     * @return SearchConsoleReport
     */
    private function emptyReport(string $status, ?string $siteUrl, string $rangeLabel): array
    {
        return [
            'status' => $status,
            'siteUrl' => $siteUrl,
            'periodLabel' => 'Données quotidiennes',
            'rangeLabel' => $rangeLabel,
            'metrics' => ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0],
            'daily' => [],
            'chart' => ['labels' => [], 'series' => [], 'axes' => []],
            'dimensions' => ['queries' => [], 'pages' => [], 'countries' => [], 'devices' => [], 'appearance' => []],
            'errorMessage' => $status === 'error'
                ? 'La connexion est configurée, mais Google Search Console n’a pas renvoyé les données. Vérifiez la propriété, l’accès du compte de service et l’API activée.'
                : null,
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
