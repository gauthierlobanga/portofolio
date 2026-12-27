<?php

use App\Filament\Widgets\FormationGlobalChartWidget;
use App\Filament\Widgets\PlatformAssessmentRadarChartWidget;
use App\Filament\Widgets\PlatformBlogPostsTrendChartWidget;
use App\Filament\Widgets\PlatformContentManagementChartWidget;
use App\Filament\Widgets\PlatformContentPerformancePolarAreaChartWidget;
use App\Filament\Widgets\PlatformLearningManagementChartWidget;
use App\Filament\Widgets\PlatformPostCategoryPieChartWidget;
use App\Filament\Widgets\PlatformRegistrationPaymentStatusChartWidget;
use App\Filament\Widgets\PlatformRegistrationsByMonthChartWidget;
use App\Filament\Widgets\PlatformRegistrationStatusChartWidget;
use App\Filament\Widgets\PlatformRevenueTrendChartWidget;
use App\Filament\Widgets\PlatformTrafficSourcesDoughnutChartWidget;
use App\Filament\Widgets\PlatformTrendChartWidget;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\AnnouncementAccessAvailable;
use App\View\Components\AnnouncementBanner;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

test('enrolled learner dashboard uses defer loading and banner row layout for mobile visibility', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    actingAs($learner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('dashboard-banner-row', false)
        ->assertSee('app-shell-utilities', false)
        ->assertSee('wire:init="__lazyLoadIsland"', false);
});

test('non-enrolled learner sees redesigned v2 home with upcoming session and competition', function (): void {
    $user = User::factory()->create([
        'name' => 'Aline Kabila',
        'email_verified_at' => now(),
    ]);

    $upcomingFormation = Formation::factory()->create([
        'title' => 'Architecture Laravel avancée',
        'status' => 'planned',
        'delivery_mode' => 'in_person',
        'location' => 'Kinshasa, RDC · adresse après confirmation',
        'niveau' => 'Intermédiaire',
        'price' => 149,
        'currency' => 'USD',
        'start_date' => now()->addDays(10)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    FormationModule::factory()->for($upcomingFormation)->create(['is_active' => true]);

    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(7),
        'event_ends_at' => now()->addDays(14),
        'title' => 'Challenge GauDev Test',
        'message' => 'Description du concours test.',
        'competition_prize' => 'Mentorat personnalisé pour les lauréats.',
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'is_active' => true,
    ]);

    actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-learner-v2-dashboard', false)
        ->assertSee('Bonjour, Aline Kabila')
        ->assertSee('Vous n’êtes inscrit à aucune formation pour le moment.')
        ->assertSee('Prochaine session')
        ->assertSee('Architecture Laravel avancée')
        ->assertSee('Présentiel, Kinshasa')
        ->assertSee('Challenge GauDev Test')
        ->assertSee('Mentorat personnalisé pour les lauréats.')
        ->assertSee(route('concours.show', $competition).'#reglement', false)
        ->assertSee('Réserver ma place')
        ->assertDontSee('gd-ann--paid', false);
});

test('announcement banner does not duplicate the competition shown on the restricted learner dashboard', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(3),
        'event_ends_at' => now()->addDays(10),
        'title' => 'Concours unique',
        'message' => 'Message concours.',
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'is_active' => true,
    ]);

    actingAs($user);

    // Simulate being on the named dashboard route
    $request = request()->create(route('dashboard'), 'GET');
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    app()->instance('request', $request);

    $banner = new AnnouncementBanner;

    expect($banner->announcement)->toBeNull();
    expect($competition->exists)->toBeTrue();
});

test('restricted learner dashboard hides competition banner and featured session when absent', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    Formation::factory()->create([
        'title' => 'Formation déjà lancée',
        'status' => 'ongoing',
        'start_date' => now()->subDays(5)->toDateString(),
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDays(10),
    ]);

    actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-learner-v2-dashboard', false)
        ->assertSee('Formation déjà lancée')
        ->assertDontSee('Prochaine session')
        ->assertDontSee('Règlement')
        ->assertDontSee('Réserver ma place');
});

test('restricted learner dashboard filters and searches formations via Livewire', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    Formation::factory()->create([
        'title' => 'API Laravel gratuite',
        'delivery_mode' => 'online',
        'start_date' => now()->subDays(5)->toDateString(),
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    Formation::factory()->create([
        'title' => 'Filament présentiel payant',
        'delivery_mode' => 'in_person',
        'start_date' => now()->subDays(5)->toDateString(),
        'price' => 120,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->assertSee('API Laravel gratuite')
        ->assertSee('Filament présentiel payant')
        ->call('setCatalogFilter', 'free')
        ->assertSee('API Laravel gratuite')
        ->assertDontSee('Filament présentiel payant')
        ->call('setCatalogFilter', 'in_person')
        ->assertSee('Filament présentiel payant')
        ->assertDontSee('API Laravel gratuite')
        ->call('setCatalogFilter', 'online')
        ->assertSee('API Laravel gratuite')
        ->assertDontSee('Filament présentiel payant')
        ->call('setCatalogFilter', 'all')
        ->set('catalogSearch', 'Filament')
        ->assertSee('Filament présentiel payant')
        ->assertDontSee('API Laravel gratuite')
        ->set('catalogSearch', 'introuvable-xyz')
        ->assertSee('Aucune formation ne correspond.')
        ->call('resetCatalogFilters')
        ->assertSee('API Laravel gratuite')
        ->assertSee('Filament présentiel payant');
});

test('server-side competition reservation is idempotent and prevents duplicate registrations', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'name' => 'David Mukendi',
        'email' => 'david@example.test',
        'email_verified_at' => now(),
    ]);

    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(4),
        'event_ends_at' => now()->addDays(11),
        'title' => 'Ligue Backend',
        'message' => 'Concours backend.',
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->call('reserveCompetition', (string) $competition->getKey())
        ->assertSee('Place réservée')
        ->assertSee('Votre place est réservée.');

    expect(AnnouncementRegistration::query()
        ->where('announcement_id', $competition->getKey())
        ->where('user_id', $user->getKey())
        ->count())->toBe(1);

    Notification::assertSentTo($user, AnnouncementAccessAvailable::class);

    // Calling again must not create a duplicate registration
    $component->call('reserveCompetition', (string) $competition->getKey())
        ->assertSee('Votre place est déjà réservée.');

    expect(AnnouncementRegistration::query()
        ->where('announcement_id', $competition->getKey())
        ->count())->toBe(1);
});

test('unverified user cannot reserve a competition place from the dashboard', function (): void {
    $user = User::factory()->create(['email_verified_at' => null]);

    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(4),
        'event_ends_at' => now()->addDays(11),
        'title' => 'Ligue Vérification',
        'message' => 'Concours.',
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'is_active' => true,
    ]);

    Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->call('reserveCompetition', (string) $competition->getKey())
        ->assertSee('Vérifiez votre adresse e-mail');

    expect(AnnouncementRegistration::query()->count())->toBe(0);
});

test('enrolled learner gets the full learner audience rather than the restricted v2 home', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create(['price' => 0]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $response = actingAs($learner)->get(route('dashboard'))->assertOk();
    $response->assertDontSee('data-learner-v2-dashboard', false);
});

test('filament admin chart widgets use consistent readable heights and radar excludes cartesian axes', function (): void {
    $widgets = [
        FormationGlobalChartWidget::class,
        PlatformAssessmentRadarChartWidget::class,
        PlatformBlogPostsTrendChartWidget::class,
        PlatformContentManagementChartWidget::class,
        PlatformContentPerformancePolarAreaChartWidget::class,
        PlatformLearningManagementChartWidget::class,
        PlatformPostCategoryPieChartWidget::class,
        PlatformRegistrationPaymentStatusChartWidget::class,
        PlatformRegistrationsByMonthChartWidget::class,
        PlatformRegistrationStatusChartWidget::class,
        PlatformRevenueTrendChartWidget::class,
        PlatformTrafficSourcesDoughnutChartWidget::class,
        PlatformTrendChartWidget::class,
    ];

    foreach ($widgets as $widgetClass) {
        $reflection = new ReflectionProperty($widgetClass, 'maxHeight');
        $widget = new $widgetClass;

        expect($reflection->getValue($widget))
            ->toBe('18rem', "Expected {$widgetClass} to use maxHeight 18rem");

        $getOptions = new ReflectionMethod($widgetClass, 'getOptions');
        $widgetOptions = $getOptions->invoke($widget);

        expect($widgetOptions['responsive'] ?? null)->toBeTrue("Expected {$widgetClass} to set responsive => true")
            ->and($widgetOptions['maintainAspectRatio'] ?? null)->toBeFalse("Expected {$widgetClass} to set maintainAspectRatio => false");
    }

    $radar = new PlatformAssessmentRadarChartWidget;
    $getOptions = new ReflectionMethod($radar, 'getOptions');
    $options = $getOptions->invoke($radar);

    expect($options['scales'])->toHaveKey('r')
        ->and($options['scales']['x']['display'] ?? null)->toBeFalse()
        ->and($options['scales']['y']['display'] ?? null)->toBeFalse();
});
