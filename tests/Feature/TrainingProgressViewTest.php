<?php

use App\Actions\Formations\IssueFormationCertificate;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\Notification;

it('shows approved free-course access and calculates progress from completed active modules', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Parcours gratuit accessible',
        'price' => null,
    ]);

    $completedModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module terminé',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module à commencer',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module supplémentaire',
        'sort_order' => 3,
        'is_active' => true,
    ]);

    $inactiveModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module archivé',
        'sort_order' => 4,
        'is_active' => false,
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $completedModule->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $inactiveModule->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Parcours gratuit accessible')
        ->assertSee('Continuer la formation')
        ->assertSee('1 sur 3 modules terminés')
        ->assertSee('Rythme d’apprentissage')
        ->assertSee('Progression par formation')
        ->assertSee('33%');
});

it('keeps paid-course content unavailable while payment is pending', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Parcours payant en attente',
        'price' => 125,
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
    ]);

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Parcours payant en attente')
        ->assertSee('Votre accès sera activé dès confirmation du paiement.')
        ->assertSee('Accès en attente')
        ->assertDontSee('Continuer la formation');
});

it('shows the learner a link to their issued certificate', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Parcours certifiant terminé',
        'price' => null,
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module validé',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $finalExam = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Examen final',
        'type' => 'exam',
        'passing_score' => 80,
        'is_active' => true,
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $finalExam->getKey(),
        'status' => 'graded',
        'score' => 80,
        'passed' => true,
        'completed_at' => now(),
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    Notification::fake();
    $certificate = app(IssueFormationCertificate::class)($registration);

    expect($certificate)->toBeInstanceOf(FormationCertificate::class)
        ->and($certificate->published_at)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Consulter mon certificat')
        ->assertSee(route('formations.certificates.show', $certificate->certificate_number), false);
});
