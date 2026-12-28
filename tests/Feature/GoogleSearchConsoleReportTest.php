<?php

use App\Actions\Analytics\BuildGoogleSearchConsoleReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('returns an explicit unconfigured state without making a request', function (): void {
    config()->set('services.google_search_console', [
        'site_url' => null,
        'client_email' => null,
        'private_key' => null,
    ]);
    Http::preventStrayRequests();

    $report = app(BuildGoogleSearchConsoleReport::class)('30d');

    expect($report['status'])->toBe('unconfigured')
        ->and($report['metrics'])->toBe(['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0])
        ->and($report['dimensions']['queries'])->toBe([]);

    Http::assertNothingSent();
});

it('builds the Search Console metrics, daily chart and breakdowns from the API', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-29 12:00:00', 'UTC'));
    $privateKey = 'cached test key';
    $siteUrl = 'sc-domain:gaudev.example';
    $clientEmail = 'gsc-test@example.iam.gserviceaccount.com';
    config()->set('services.google_search_console', [
        'site_url' => $siteUrl,
        'client_email' => $clientEmail,
        'private_key' => $privateKey,
    ]);
    Cache::put('google-search-console:access-token:'.hash('sha256', $clientEmail), 'search-console-test-token', now()->addMinutes(50));

    Http::fake(function (Request $request) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response(['access_token' => 'search-console-test-token', 'expires_in' => 3600]);
        }

        $dimensions = $request->data()['dimensions'] ?? [];

        if ($dimensions === []) {
            return Http::response(['rows' => [[
                'clicks' => 11,
                'impressions' => 136,
                'ctr' => 0.081,
                'position' => 42.3,
            ]]]);
        }

        if ($dimensions === ['date']) {
            return Http::response(['rows' => [[
                'keys' => [$request->data()['startDate']],
                'clicks' => 2,
                'impressions' => 24,
                'ctr' => 0.0833,
                'position' => 3.2,
            ]]]);
        }

        $rowKey = match ($dimensions[0]) {
            'query' => 'gaudev',
            'page' => 'https://gaudev.example/formations',
            'country' => 'cod',
            'device' => 'MOBILE',
            default => 'WEB',
        };

        return Http::response(['rows' => [[
            'keys' => [$rowKey],
            'clicks' => 11,
            'impressions' => 19,
            'ctr' => 0.579,
            'position' => 3.2,
        ]]]);
    });

    $report = app(BuildGoogleSearchConsoleReport::class)('30d');

    expect($report['status'])->toBe('connected')
        ->and($report['siteUrl'])->toBe($siteUrl)
        ->and($report['metrics'])->toBe(['clicks' => 11, 'impressions' => 136, 'ctr' => 8.1, 'position' => 42.3])
        ->and($report['daily'])->toHaveCount(30)
        ->and($report['daily'][0]['clicks'])->toBe(2)
        ->and($report['daily'][1]['clicks'])->toBe(0)
        ->and($report['dimensions']['queries'][0]['label'])->toBe('gaudev')
        ->and($report['dimensions']['queries'][0]['ctr'])->toBe(57.9)
        ->and($report['chart']['series'])->toHaveCount(4);

    $dailyReport = app(BuildGoogleSearchConsoleReport::class)('24h');

    expect($dailyReport['daily'])->toHaveCount(1)
        ->and($dailyReport['periodLabel'])->toBe('Dernier jour complet disponible');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), rawurlencode($siteUrl))
        && ($request->data()['dimensions'] ?? []) === ['query']);
});

it('returns a safe connection error when Search Console rejects the configured account', function (): void {
    $privateKey = 'cached test key';
    $clientEmail = 'gsc-error@example.iam.gserviceaccount.com';
    config()->set('services.google_search_console', [
        'site_url' => 'sc-domain:gaudev.example',
        'client_email' => $clientEmail,
        'private_key' => $privateKey,
    ]);
    Cache::put('google-search-console:access-token:'.hash('sha256', $clientEmail), 'search-console-test-token', now()->addMinutes(50));

    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'search-console-test-token'], 200),
        'searchconsole.googleapis.com/*' => Http::response(['error' => ['message' => 'private details']], 403),
    ]);

    $report = app(BuildGoogleSearchConsoleReport::class)('7d');

    expect($report['status'])->toBe('error')
        ->and($report['errorMessage'])->toContain('Vérifiez la propriété')
        ->and($report['errorMessage'])->not->toContain('private details');
});
