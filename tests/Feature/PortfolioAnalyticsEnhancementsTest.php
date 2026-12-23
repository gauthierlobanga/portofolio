<?php

use App\Actions\Analytics\BuildPortfolioAnalyticsDashboard;
use App\Filament\Pages\PortfolioAnalytics;
use App\Models\PortfolioAnalyticsEvent;
use App\Models\PortfolioAnalyticsPresence;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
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
        ->assertSee('période équivalente')
        ->assertSee('Pages les plus consultées')
        ->assertSee('Sources de trafic')
        ->assertSee('data-portfolio-bar-chart', false);
});
