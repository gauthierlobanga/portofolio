<?php

use App\Actions\Learning\BuildLearningTaskBoard;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\DB;

it('renders learner tasks when an active formation has modules', function (): void {
    $learner = User::factory()->create(['is_active' => true]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => null,
        'delivery_mode' => 'online',
        'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module de test visible',
    ]);
    ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Projet pratique visible',
        'slug' => 'projet-pratique-visible',
        'activity_type' => 'project',
    ]);
    Assessment::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation visible',
        'type' => 'quiz',
        'is_active' => true,
    ]);

    $this->actingAs($learner)
        ->get(route('learning.tasks'))
        ->assertOk()
        ->assertSee('Parcours de formation')
        ->assertSee($formation->title)
        ->assertSee($module->title)
        ->assertSee('Projet pratique visible')
        ->assertSee('Évaluation visible')
        ->assertSee(route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]));
});

it('shows modules only when required admission tests have been passed', function (): void {
    $learner = User::factory()->create(['is_active' => true]);
    $openFormation = Formation::factory()->create([
        'title' => 'Formation sans test',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => null,
        'requires_admission_test' => false,
    ]);
    $gatedFormation = Formation::factory()->create([
        'title' => 'Formation avec test réussi',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => null,
        'requires_admission_test' => false,
    ]);
    $blockedFormation = Formation::factory()->create([
        'title' => 'Formation avec test non réussi',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => null,
        'requires_admission_test' => false,
    ]);

    foreach ([$openFormation, $gatedFormation, $blockedFormation] as $formation) {
        FormationRegistration::factory()->approved()->create([
            'formation_id' => $formation->getKey(),
            'user_id' => $learner->getKey(),
            'payment_status' => FormationRegistration::PAYMENT_FREE,
        ]);
    }

    $passedAdmission = Assessment::query()->create([
        'formation_id' => $gatedFormation->getKey(),
        'title' => 'Test d’admission réussi',
        'type' => 'admission',
        'is_active' => true,
    ]);
    $unpassedAdmission = Assessment::query()->create([
        'formation_id' => $blockedFormation->getKey(),
        'title' => 'Test d’admission non réussi',
        'type' => 'admission',
        'is_active' => true,
    ]);
    $gatedFormation->update([
        'requires_admission_test' => true,
        'admission_assessment_id' => $passedAdmission->getKey(),
    ]);
    $blockedFormation->update([
        'requires_admission_test' => true,
        'admission_assessment_id' => $unpassedAdmission->getKey(),
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $passedAdmission->getKey(),
        'status' => 'graded',
        'passed' => true,
    ]);
    FormationModule::factory()->create([
        'formation_id' => $openFormation->getKey(),
        'title' => 'Module sans test',
    ]);
    FormationModule::factory()->create([
        'formation_id' => $gatedFormation->getKey(),
        'title' => 'Module débloqué après test',
    ]);
    FormationModule::factory()->create([
        'formation_id' => $blockedFormation->getKey(),
        'title' => 'Module encore bloqué',
    ]);

    $this->actingAs($learner)
        ->get(route('learning.tasks'))
        ->assertOk()
        ->assertSee('Module sans test')
        ->assertSee('Module débloqué après test')
        ->assertDontSee('Module encore bloqué');
});

it('loads prerequisite progress in a fixed number of queries as modules grow', function (): void {
    $learner = User::factory()->create(['is_active' => true]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => null,
        'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $prerequisite = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Prérequis terminé',
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $prerequisite->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    foreach (range(1, 6) as $index) {
        $module = FormationModule::factory()->create([
            'formation_id' => $formation->getKey(),
            'title' => "Module avec prérequis {$index}",
            'prerequisite_module_id' => $prerequisite->getKey(),
        ]);
        ModuleProject::query()->create([
            'formation_module_id' => $module->getKey(),
            'title' => "Travail avec prérequis {$index}",
            'slug' => "travail-avec-prerequis-{$index}",
            'activity_type' => 'project',
        ]);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $board = app(BuildLearningTaskBoard::class)->for($learner);
    $progressQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains(strtolower($query['query']), 'user_module_progress'))
        ->count();

    DB::disableQueryLog();

    expect($board['total'])->toBe(12)
        ->and($progressQueries)->toBeLessThanOrEqual(2);
});
