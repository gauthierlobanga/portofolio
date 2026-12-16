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
use Livewire\Livewire;

it('shows approved free-course access and calculates progress from completed active modules', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Parcours gratuit accessible',
        'price' => null,
    ]);

    $completedModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module terminé',
        'slug' => 'module-termine',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $nextModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module à commencer',
        'slug' => 'module-a-commencer',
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
        ->assertSee('Commencer le module suivant')
        ->assertSee('Prochaine étape')
        ->assertSee($nextModule->title)
        ->assertSee(route('formations.learn', ['formation' => $formation->slug, 'module' => $nextModule->slug]), false)
        ->assertSee('1 sur 3 modules terminés')
        ->assertSee('Rythme d’apprentissage')
        ->assertSee('Progression par formation')
        ->assertSee('33%');
});

it('suggests another formation after every active module is complete', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Parcours entièrement validé',
        'price' => null,
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Dernier module validé',
        'slug' => 'dernier-module-valide',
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

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Formation terminée')
        ->assertSee('Vous avez validé les 1 modules.')
        ->assertSee('Explorer les formations')
        ->assertSee(route('formations.index'), false);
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

it('keeps completed course and certificate history visible after course access expires', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create([
        'title' => 'Formation terminée avec accès expiré',
        'price' => null,
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module validé avant expiration',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $failedModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module à reprendre',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
        'access_expires_at' => now()->subDay(),
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'completed',
        'completed_at' => now()->subDays(2),
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $failedModule->getKey(),
        'status' => 'failed',
        'completed_at' => now()->subDay(),
    ]);
    $certificate = FormationCertificate::factory()->create([
        'formation_registration_id' => $registration->getKey(),
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'certificate_number' => 'CERT-HISTORY-2026',
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Formation terminée avec accès expiré')
        ->assertSee('Historique des modules')
        ->assertSee('Module validé avant expiration')
        ->assertSee('Module à reprendre')
        ->assertSee('À reprendre')
        ->assertSee('CERT-HISTORY-2026')
        ->assertSee(route('formations.certificates.show', $certificate->certificate_number), false);
});

it('shows passed, failed, and awaiting-review assessment attempts in learning history', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['title' => 'Parcours des évaluations']);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module de pratique',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $practical = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'TP API REST',
        'type' => 'tp',
        'is_active' => true,
    ]);
    $tutorial = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'TD requêtes SQL',
        'type' => 'td',
        'is_active' => true,
    ]);
    $exam = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Examen final',
        'type' => 'exam',
        'is_active' => true,
    ]);

    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $practical->getKey(),
        'status' => 'graded',
        'score' => 45,
        'passed' => false,
        'started_at' => now()->subDays(3),
        'completed_at' => now()->subDays(3),
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $practical->getKey(),
        'status' => 'graded',
        'score' => 88,
        'passed' => true,
        'started_at' => now()->subDay(),
        'completed_at' => now()->subDay(),
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $tutorial->getKey(),
        'status' => 'completed',
        'started_at' => now()->subHours(3),
        'completed_at' => now()->subHours(2),
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $exam->getKey(),
        'status' => 'graded',
        'score' => 60,
        'passed' => false,
        'started_at' => now()->subHours(4),
        'completed_at' => now()->subHours(4),
    ]);

    $this->actingAs($user)
        ->get(route('formations.suivi'))
        ->assertOk()
        ->assertSee('Historique des exercices et examens')
        ->assertSee('TP API REST')
        ->assertSee('TD requêtes SQL')
        ->assertSee('Examen final')
        ->assertSee('Réussie')
        ->assertSee('Échec · à retenter')
        ->assertSee('Correction en cours');
});

it('paginates the full assessment history so older failed attempts remain accessible', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['title' => 'Historique complet']);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation générale',
        'type' => 'quiz',
        'is_active' => true,
    ]);

    for ($attempt = 1; $attempt <= 10; $attempt++) {
        UserAssessmentAttempt::query()->create([
            'user_id' => $user->getKey(),
            'assessment_id' => $assessment->getKey(),
            'status' => 'graded',
            'score' => 90,
            'passed' => true,
            'started_at' => now()->subMinutes($attempt),
            'completed_at' => now()->subMinutes($attempt),
        ]);
    }

    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'graded',
        'score' => 40,
        'passed' => false,
        'started_at' => now()->subDay(),
        'completed_at' => now()->subDay(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::formations.suivi')
        ->assertSee('Historique des exercices et examens')
        ->assertDontSee('Échec · à retenter')
        ->call('nextPage', 'assessment-history-page')
        ->assertSee('Échec · à retenter');
});
