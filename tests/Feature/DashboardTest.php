<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserModuleProgress;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('authenticated users see the learning dashboard analytics and notifications', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['price' => 0]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $component = Livewire::actingAs($user)->test('pages::dashboard');
    $dashboardData = $component->instance()->dashboardData;

    expect($dashboardData['dashboardAudience'])->toBe('learner')
        ->and($dashboardData['stats']['courses'])->toBe(1)
        ->and($dashboardData['chartData']['activity']['labels'])->toHaveCount(7)
        ->and($dashboardData['notifications'])->toHaveCount(1)
        ->and($dashboardData['notifications']->first()?->data['type'])->toBe('welcome_to_platform');
});

test('learner dashboard only lists the signed-in user’s accessible formations', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownFormation = Formation::factory()->create(['title' => 'Mon parcours Laravel', 'price' => 0]);
    $otherFormation = Formation::factory()->create(['title' => 'Parcours privé d’un autre apprenant', 'price' => 0]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $ownFormation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $otherFormation->getKey(),
        'user_id' => $otherUser->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $dashboardData = Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->instance()
        ->dashboardData;

    $accessibleFormationTitles = $dashboardData['accessibleRegistrations']
        ->map(fn (FormationRegistration $registration): string => $registration->formation->title);

    expect($accessibleFormationTitles)->toContain($ownFormation->title)
        ->and($accessibleFormationTitles)->not->toContain($otherFormation->title);
});

test('learner dashboard suggests the next module after the last visited module is completed', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Formation avec une prochaine étape',
        'price' => 0,
    ]);
    $completedModule = FormationModule::factory()->for($formation)->create([
        'title' => 'Module déjà validé',
        'slug' => 'module-deja-valide',
        'sort_order' => 1,
    ]);
    $nextModule = FormationModule::factory()->for($formation)->create([
        'title' => 'Module à découvrir ensuite',
        'slug' => 'module-a-decouvrir-ensuite',
        'sort_order' => 2,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $completedModule->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
        'last_accessed_at' => now(),
    ]);

    $dashboardData = Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->instance()
        ->dashboardData;

    expect($dashboardData['resumeSuggestedModule']?->is($nextModule))->toBeTrue()
        ->and($dashboardData['resumeSuggestedModuleAccessible'])->toBeTrue()
        ->and($dashboardData['resumeFormationCompleted'])->toBeFalse();
});

test('learner dashboard recommends another course when the last course is complete', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Formation terminée du tableau de bord',
        'price' => 0,
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Dernier module du tableau de bord',
        'slug' => 'dernier-module-dashboard',
        'sort_order' => 1,
    ]);
    $nextFormation = Formation::factory()->create([
        'title' => 'Formation suivante recommandée',
        'price' => 0,
    ]);
    FormationModule::factory()->for($nextFormation)->create([
        'title' => 'Premier module recommandé',
        'sort_order' => 1,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
        'last_accessed_at' => now(),
    ]);

    $dashboardData = Livewire::actingAs($user)
        ->test('pages::dashboard')
        ->instance()
        ->dashboardData;

    expect($dashboardData['resumeFormationCompleted'])->toBeTrue()
        ->and($dashboardData['resumeCertificate'])->toBeNull()
        ->and($dashboardData['nextFormationRecommendation']['title'])->toBe($nextFormation->title)
        ->and($dashboardData['nextFormationRecommendation']['url'])->toBe(route('formations.show', $nextFormation->slug));
});
