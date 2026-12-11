<?php

use App\Models\Announcement;
use App\Models\FavoriteCollection;
use App\Models\Formation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('renders reusable date-picker and time-picker components in date, datetime, and time modes', function (): void {
    $dateHtml = Blade::render('<x-date-picker name="appointment_date" label="Date" value="2026-12-20" />');
    $datetimeHtml = Blade::render('<x-date-picker name="starts_at" mode="datetime" label="Début" value="2026-12-20T14:30" />');
    $timeHtml = Blade::render('<x-time-picker name="meeting_time" label="Heure" value="14:30" />');

    expect($dateHtml)
        ->toContain('name="appointment_date"')
        ->toContain('hasTime: false')
        ->not->toContain('type="date"')
        ->and($datetimeHtml)
        ->toContain('name="starts_at"')
        ->toContain('hasTime: true')
        ->not->toContain('type="datetime-local"')
        ->and($timeHtml)
        ->toContain('name="meeting_time"')
        ->not->toContain('type="time"');
});

it('renders modern confirmation modal markup in public and dashboard layouts', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $publicResponse = $this->withoutVite()->get(route('work-with-us'));
    $trainerResponse = $this->withoutVite()->actingAs($trainer)->get(route('trainer.competitions'));

    $publicResponse->assertOk()
        ->assertSee('data-modal="gaudev-confirm"', false)
        ->assertDontSee('type="date"', false);

    $trainerResponse->assertOk()
        ->assertSee('data-modal="gaudev-confirm"', false)
        ->assertDontSee('wire:confirm', false)
        ->assertDontSee('type="datetime-local"', false);
});

it('replaces native browser dialogs with flux confirmation triggers on campus, wishlist, and trainer competitions', function (): void {
    Notification::fake();

    $learner = User::factory()->create([
        'email_verified_at' => now(),
        'campus_status' => 'verified',
        'campus_verified_at' => now(),
        'campus_university' => 'Université GauDev',
        'campus_consent_at' => now(),
    ])->fresh();
    $collection = FavoriteCollection::query()->create([
        'user_id' => $learner->getKey(),
        'name' => 'Favoris Laravel',
    ]);
    $trainer = User::factory()->create([
        'email_verified_at' => now(),
    ])->fresh();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));
    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'competition_format' => 'hackathon',
        'event_format' => 'online',
        'event_starts_at' => now()->subDays(2),
        'event_ends_at' => now()->addDays(2),
        'title' => 'Concours Backend',
        'message' => 'Challenge architecture Laravel.',
        'is_active' => true,
        'created_by' => $trainer->getKey(),
    ]);

    $campusResponse = $this->withoutVite()->actingAs($learner)->get(route('dashboard.campus', ['tab' => 'privacy']));
    $wishlistResponse = $this->withoutVite()->actingAs($learner)->get(route('dashboard.favorites'));
    $trainerEventsResponse = $this->withoutVite()->actingAs($trainer)->get(route('trainer.events'));
    $trainerExamsResponse = $this->withoutVite()->actingAs($trainer)->get(route('trainer.exams'));
    $correctionsResponse = $this->withoutVite()->actingAs($trainer)->get(route('trainer.competitions.corrections', $competition));

    $campusResponse->assertOk()
        ->assertSee('gaudev-confirm', false)
        ->assertDontSee('wire:confirm', false);

    $wishlistResponse->assertOk()
        ->assertSee('gaudev-confirm', false)
        ->assertSee($collection->name)
        ->assertDontSee('wire:confirm', false);

    $trainerEventsResponse->assertOk()
        ->assertDontSee('type="datetime-local"', false);

    $trainerExamsResponse->assertOk()
        ->assertSee('role="tablist"', false)
        ->assertDontSee('<select wire:model.live="formationFilter"', false);

    $correctionsResponse->assertOk()
        ->assertDontSee('wire:confirm', false);
});

it('persists work-with-us appointment dates submitted in Y-m-d format', function (): void {
    Notification::fake();

    $date = now()->addDays(3)->toDateString();

    Livewire::test('pages::site.work-with-us')
        ->set('fullName', 'Amina Diallo')
        ->set('email', 'amina@example.com')
        ->set('telephoneCountry', '')
        ->set('telephone', '')
        ->set('appointmentDate', $date)
        ->set('appointmentSlot', '14:00 - 16:00')
        ->set('appointmentChannel', 'visio_meet')
        ->set('projectType', 'web_saas')
        ->set('description', 'Architecture d’une plateforme éducative sur Laravel.')
        ->call('submitInquiry')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);
});

it('renders compact search bars and icon help tabs across help center pages', function (): void {
    foreach (['help.center', 'faq', 'support', 'community'] as $routeName) {
        $this->withoutVite()
            ->get(route($routeName))
            ->assertOk()
            ->assertSee('Centre d’aide')
            ->assertSee('Communauté');
    }
});

it('renders modern Flux UI radio and checkbox cards without shadows on formation registration', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()])->fresh();
    $formation = Formation::factory()->create([
        'slug' => 'api-rest-flux-ui',
        'title' => 'API REST sécurisée',
        'price' => 45,
        'currency' => 'EUR',
        'status' => 'upcoming',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'registration_deadline' => now()->addDays(10),
        'requires_admission_test' => false,
    ]);

    $this->withoutVite()
        ->actingAs($learner)
        ->get(route('formations.registration', $formation->slug))
        ->assertOk()
        ->assertSee('data-flux-radio-group', false)
        ->assertSee('data-flux-checkbox-cards', false)
        ->assertDontSee('type="radio"', false);

    Livewire::actingAs($learner)
        ->test('pages::formations.registration', ['formation' => $formation])
        ->assertSeeHtml('data-flux-radio-group')
        ->assertSeeHtml('data-flux-checkbox-cards')
        ->assertDontSeeHtml('shadow-sm');
});
