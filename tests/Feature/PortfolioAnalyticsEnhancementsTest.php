<?php

use App\Actions\Analytics\BuildPortfolioAnalyticsDashboard;
use App\Filament\Pages\PortfolioAnalytics;
use App\Models\PortfolioAnalyticsEvent;
use App\Models\PortfolioAnalyticsPresence;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->withoutVite();
});

it('compares matching periods and filters the event journal while aggregating active pages', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-22 12:00:00'));

    $viewer = User::factory()->create();
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));
    $returningVisitor = hash('sha256', 'returning');

    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $returningVisitor,
        'event' => 'page_view',
        'route_name' => 'formations.show',
        'created_at' => now()->subDays(6),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $returningVisitor,
        'event' => 'page_view',
        'route_name' => 'formations.show',
        'created_at' => now()->subDays(5),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => hash('sha256', 'current-other'),
        'event' => 'page_view',
        'route_name' => 'projects.index',
        'created_at' => now()->subDays(4),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => hash('sha256', 'previous'),
        'event' => 'page_view',
        'route_name' => 'posts.index',
        'created_at' => now()->subDays(35),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => hash('sha256', 'current-search'),
        'event' => 'search',
        'route_name' => 'search.index',
        'created_at' => now()->subDay(),
    ]);

    PortfolioAnalyticsPresence::query()->create([
        'visitor_id' => hash('sha256', 'active-formation-1'),
        'platform' => 'linux',
        'device_type' => 'desktop',
        'traffic_source' => 'direct',
        'route_name' => 'formations.show',
        'last_seen_at' => now()->subMinute(),
    ]);
    PortfolioAnalyticsPresence::query()->create([
        'visitor_id' => hash('sha256', 'active-formation-2'),
        'platform' => 'ios',
        'device_type' => 'mobile',
        'traffic_source' => 'search',
        'route_name' => 'formations.show',
        'last_seen_at' => now()->subMinutes(2),
    ]);

    $dashboard = app(BuildPortfolioAnalyticsDashboard::class)(
        $viewer,
        '30d',
        'page_view',
        'formations',
    );

    expect($dashboard['metrics'][3]['value'])->toBe(3)
        ->and($dashboard['metrics'][3]['comparison']['previous'])->toBe(1)
        ->and($dashboard['metrics'][3]['comparison']['label'])->toBe('+200,0 %')
        ->and($dashboard['recentEventCount'])->toBe(2)
        ->and($dashboard['recentEvents'])->toHaveCount(2)
        ->and($dashboard['topPages'][0])->toBe([
            'route' => 'formations.show',
            'views' => 2,
            'visitors' => 1,
            'percentage' => 66.7,
        ])
        ->and($dashboard['activePages'][0])->toBe(['route' => 'formations.show', 'visitors' => 2]);

    CarbonImmutable::setTestNow();
});

it('exports only filtered analytics dimensions and protects CSV formula values', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-22 12:00:00'));

    $viewer = User::factory()->create();
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));

    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'route_name' => '=HYPERLINK("https://example.test")',
        'metadata' => ['search_term' => 'private query', 'form_value' => 'private answer'],
        'action_name' => 'private action text',
        'device_type' => 'desktop',
        'platform' => 'linux',
        'created_at' => now()->subDay(),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'search',
        'route_name' => 'search.index',
        'created_at' => now()->subDay(),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'route_name' => 'old.archive',
        'created_at' => now()->subDays(45),
    ]);

    $response = app(BuildPortfolioAnalyticsDashboard::class)->exportCsv($viewer, '30d', 'page_view');

    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($csv)->toContain('date_utc,event,route,device,platform,source,social_network,http_method,status_code')
        ->and($csv)->toContain("'=HYPERLINK")
        ->and($csv)->toContain('page_view')
        ->and($csv)->not->toContain('private query')
        ->and($csv)->not->toContain('private answer')
        ->and($csv)->not->toContain('private action text')
        ->and($csv)->not->toContain('search.index')
        ->and($csv)->not->toContain('old.archive');

    CarbonImmutable::setTestNow();
});

it('downloads the CSV instead of rendering the analytics page from the export action', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin);

    Livewire::test(PortfolioAnalytics::class)
        ->call('exportEvents')
        ->assertFileDownloaded(contentType: 'text/csv; charset=UTF-8');
});

it('calculates source percentages against all tracked page views', function (): void {
    $viewer = User::factory()->create();
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));

    foreach (range(1, 11) as $sourceNumber) {
        PortfolioAnalyticsEvent::factory()->create([
            'event' => 'page_view',
            'traffic_source' => 'source-'.$sourceNumber,
        ]);
    }

    $dashboard = app(BuildPortfolioAnalyticsDashboard::class)($viewer);

    expect($dashboard['sources'])->toHaveCount(10)
        ->and($dashboard['sources'][0]['percentage'])->toBe(9.1);
});

it('stores consented performance and seo telemetry without retaining visitor content', function (): void {
    $consent = json_encode(['necessary' => true, 'analytics' => true], JSON_THROW_ON_ERROR);
    $payload = [
        'route_name' => 'home',
        'load_ms' => 3400,
        'fcp_ms' => 920,
        'lcp_ms' => 2800,
        'interaction_ms' => 185,
        'cls_milli' => 45,
        'seo_scope' => 'public',
        'seo_score' => 6,
        'seo_title' => true,
        'seo_description' => true,
        'seo_canonical' => true,
        'seo_h1' => true,
        'seo_open_graph' => true,
        'seo_indexable' => true,
        'form_value' => 'must not be retained',
    ];

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36 Edg/125.0.0.0')
        ->postJson(route('analytics.page-performance'), $payload)
        ->assertNoContent();

    expect(PortfolioAnalyticsEvent::query()->where('event', 'page_performance')->count())->toBe(0);

    $this->withCredentials()
        ->withCookie('cookie_consent', $consent)
        ->postJson(route('analytics.page-performance'), $payload)
        ->assertNoContent();

    $event = PortfolioAnalyticsEvent::query()->where('event', 'page_performance')->sole();

    expect($event->browser)->toBe('edge')
        ->and($event->device_type)->toBe('desktop')
        ->and($event->route_name)->toBe('home')
        ->and($event->metadata)->toMatchArray([
            'load_ms' => 3400,
            'lcp_ms' => 2800,
            'interaction_ms' => 185,
            'seo_scope' => 'public',
            'seo_score' => 6,
            'seo_indexable' => 1,
        ])
        ->and($event->metadata)->not->toHaveKey('form_value');
});

it('builds browser, device performance, seo, and failed event summaries', function (): void {
    $viewer = User::factory()->create();
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));

    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'browser' => 'chrome',
        'device_type' => 'desktop',
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'browser' => 'edge',
        'device_type' => 'mobile',
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_performance',
        'device_type' => 'desktop',
        'metadata' => ['load_ms' => 1400, 'fcp_ms' => 700, 'lcp_ms' => 2100, 'interaction_ms' => 120, 'cls_milli' => 40, 'seo_scope' => 'public', 'seo_score' => 6, 'seo_title' => 1, 'seo_description' => 1, 'seo_canonical' => 1, 'seo_h1' => 1, 'seo_open_graph' => 1, 'seo_indexable' => 1],
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_performance',
        'device_type' => 'mobile',
        'metadata' => ['load_ms' => 3200, 'fcp_ms' => 1300, 'lcp_ms' => 3400, 'interaction_ms' => 260, 'cls_milli' => 180, 'seo_scope' => 'public', 'seo_score' => 4, 'seo_title' => 1, 'seo_description' => 1, 'seo_canonical' => 1, 'seo_h1' => 1, 'seo_open_graph' => 0, 'seo_indexable' => 0],
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_performance',
        'device_type' => 'mobile',
        'metadata' => ['load_ms' => 1100, 'lcp_ms' => 1300, 'seo_scope' => 'private', 'seo_score' => 1, 'seo_indexable' => 0],
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'user_action',
        'route_name' => 'home',
        'http_method' => 'POST',
        'status_code' => 500,
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'user_action',
        'route_name' => 'trainers.index',
        'http_method' => 'GET',
        'status_code' => 404,
    ]);

    $dashboard = app(BuildPortfolioAnalyticsDashboard::class)($viewer);
    $mobilePerformance = collect($dashboard['performance']['devices'])->firstWhere('key', 'mobile');

    expect($dashboard['browsers'])->toHaveCount(2)
        ->and(collect($dashboard['browsers'])->pluck('key')->all())->toContain('chrome')
        ->and($mobilePerformance['load_ms'])->toBe(3200)
        ->and($mobilePerformance['lcp_ms'])->toBe(3400)
        ->and($dashboard['performance']['seo']['score'])->toBe(5.0)
        ->and($dashboard['performance']['seo']['samples'])->toBe(2)
        ->and($dashboard['failedEventCount'])->toBe(2)
        ->and($dashboard['failedEvents']->firstWhere('status_code', 404)?->failure_cause)->toBe('Page ou ressource introuvable.')
        ->and($dashboard['failedEvents']->firstWhere('status_code', 500)?->failure_cause)->toContain('journaux Laravel');

    $filteredDashboard = app(BuildPortfolioAnalyticsDashboard::class)($viewer, '30d', 'all', '', 24, 'trainers');

    expect($filteredDashboard['failedEventResultCount'])->toBe(1)
        ->and($filteredDashboard['failedEvents'][0]->route_name)->toBe('trainers.index')
        ->and($dashboard['insights'])->not->toBeEmpty();
});

it('blocks inactive or non-admin users from accessing analytics exports', function (): void {
    $viewer = User::factory()->create();
    $page = new PortfolioAnalytics;
    $page->boot(app(BuildPortfolioAnalyticsDashboard::class));

    $this->actingAs($viewer);

    expect(PortfolioAnalytics::canAccess())->toBeFalse()
        ->and(fn () => $page->exportEvents())->toThrow(HttpException::class);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin);

    expect(PortfolioAnalytics::canAccess())->toBeTrue();

    $admin->forceFill(['is_active' => false])->save();
    expect(PortfolioAnalytics::canAccess())->toBeFalse();
});

it('renders the analytics controls in the Filament page for an active panel administrator', function (): void {
    config()->set('services.google_search_console', [
        'site_url' => null,
        'client_email' => null,
        'private_key' => null,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'route_name' => 'home',
        'traffic_source' => 'direct',
        'created_at' => now()->subHour(),
    ]);

    $this->actingAs($admin)
        ->get(route('filament.admin.pages.portfolio-analytics'))
        ->assertOk()
        ->assertSee('Pages actives maintenant')
        ->assertSee('Rechercher dans le journal')
        ->assertSee('Exporter CSV')
        ->assertSee('Mettre en pause')
        ->assertSee('min-w-0 w-full max-w-full overflow-x-clip', false)
        ->assertSee('période équivalente')
        ->assertSee('Pages les plus consultées')
        ->assertSee('Sources de trafic')
        ->assertSee('Navigateurs utilisés')
        ->assertSee('Performance réelle')
        ->assertSee('Performances Google Search Console')
        ->assertSee('Connectez votre propriété Search Console')
        ->assertSee('Signaux SEO des pages publiques')
        ->assertSee('Insights intelligents')
        ->assertSee('Événements HTTP en échec')
        ->assertSee('data-portfolio-bar-chart', false);
});

it('stores one Filament database notification for a throttled server failure', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Route::middleware('web')
        ->get('/__test-server-failure', fn () => response('', 503))
        ->name('tests.server.failure');

    $this->actingAs($admin)
        ->get('/__test-server-failure')
        ->assertStatus(503);

    $this->actingAs($admin)
        ->get('/__test-server-failure')
        ->assertStatus(503);

    expect($admin->notifications()->where('data->title', 'Erreur serveur HTTP 503')->count())->toBe(1)
        ->and($admin->notifications()->where('data->title', 'Erreur serveur HTTP 503')->first()->data['title'])->toBe('Erreur serveur HTTP 503');
});
