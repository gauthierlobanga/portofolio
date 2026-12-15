<?php

use App\Livewire\Formations\SubmitModuleProject;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\PlanAbonnement;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Models\UserSubscription;
use App\Notifications\ProjectSubmissionReviewed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('lets an approved verified learner submit a project and prevents duplicate submission', function (): void {
    projectSubmissionWebRiskAcceptsUrls();

    $formation = Formation::factory()->create([
        'is_active' => true,
        'price' => null,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Projet pratique',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Portfolio accessible',
        'points' => 100,
        'is_mandatory' => true,
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    Livewire::actingAs($user)
        ->test(SubmitModuleProject::class, ['project' => $project])
        ->assertSee('Remettre mon projet')
        ->set('submissionUrl', 'https://github.com/example/portfolio')
        ->set('notes', 'La navigation clavier est incluse.')
        ->call('submit')
        ->assertHasNoErrors();

    $submission = UserProjectSubmission::query()->firstOrFail();

    expect($submission->user_id)->toBe($user->getKey())
        ->and($submission->module_project_id)->toBe($project->getKey())
        ->and($submission->status)->toBe(UserProjectSubmission::STATUS_SUBMITTED)
        ->and($submission->submission_url)->toBe('https://github.com/example/portfolio')
        ->and($submission->notes)->toBe('La navigation clavier est incluse.')
        ->and($submission->submitted_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test('pages::formations.project', ['formation' => $formation, 'project' => $project])
        ->assertSee('En attente de correction')
        ->assertSee('Historique des remises');

    Livewire::actingAs($user)
        ->test(SubmitModuleProject::class, ['project' => $project])
        ->set('submissionUrl', 'https://github.com/example/second-version')
        ->call('submit')
        ->assertForbidden();

    expect(UserProjectSubmission::query()->count())->toBe(1);
});

it('lets an active Premium subscriber submit a project without a separate formation registration', function (): void {
    projectSubmissionWebRiskAcceptsUrls();

    $formation = Formation::factory()->create([
        'is_active' => true,
        'price' => 150,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Projet Premium',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Application annuelle',
        'points' => 100,
        'is_mandatory' => true,
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $plan = PlanAbonnement::query()->create([
        'name' => 'Premium annuel',
        'slug' => 'premium-annuel-projet',
        'billing_cycle' => PlanAbonnement::CYCLE_YEARLY,
        'price' => 120,
        'currency' => 'EUR',
        'features' => ['Accès aux formations et remises de projets'],
        'is_active' => true,
        'sort_order' => 1,
    ]);
    UserSubscription::query()->create([
        'user_id' => $user->getKey(),
        'plan_abonnement_id' => $plan->getKey(),
        'status' => UserSubscription::STATUS_ACTIVE,
        'amount' => 120,
        'currency' => 'EUR',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addYear(),
        'approved_at' => now()->subDay(),
    ]);

    expect($user->hasActivePremiumSubscription())->toBeTrue()
        ->and(FormationRegistration::query()->where('user_id', $user->getKey())->exists())->toBeFalse();

    Livewire::actingAs($user)
        ->test(SubmitModuleProject::class, ['project' => $project])
        ->assertSee('Envoyer au formateur')
        ->set('submissionUrl', 'https://github.com/example/premium-project')
        ->call('submit')
        ->assertHasNoErrors();

    expect(UserProjectSubmission::query()->where('user_id', $user->getKey())->exists())->toBeTrue();
});

it('does not allow project submission without a verified account and approved enrollment', function (): void {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'price' => null,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Projet privé',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Application de démonstration',
    ]);
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user);

    Livewire::test(SubmitModuleProject::class, ['project' => $project])
        ->assertSee('Vérifiez votre adresse e-mail')
        ->set('submissionUrl', 'https://github.com/example/demo')
        ->call('submit')
        ->assertForbidden();

    expect(UserProjectSubmission::query()->count())->toBe(0);
});

it('sends a notification with the grade when a submitted project is reviewed', function (): void {
    $formation = Formation::factory()->create(['published_at' => now()->subMinute()]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation pratique',
        'sort_order' => 1,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Page de démonstration',
        'points' => 20,
    ]);
    $user = User::factory()->create();
    $submission = UserProjectSubmission::query()->create([
        'user_id' => $user->getKey(),
        'module_project_id' => $project->getKey(),
        'submission_url' => 'https://github.com/example/demo',
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ]);

    Notification::fake();

    $connection = DB::connection();
    $transactionManager = app(DatabaseTransactionsManager::class);
    $connection->setTransactionManager(new DatabaseTransactionsManager);

    try {
        $submission->update([
            'status' => UserProjectSubmission::STATUS_GRADED,
            'grade' => '18',
            'feedback' => 'Très bon travail, les tests sont complets.',
        ]);
    } finally {
        $connection->setTransactionManager($transactionManager);
    }

    Notification::assertSentTo($user, ProjectSubmissionReviewed::class, function (ProjectSubmissionReviewed $notification) use ($project, $user): bool {
        $message = $notification->toMail($user);

        return $notification instanceof ShouldQueue
            && $notification->toArray(new stdClass)['grade'] === '18'
            && $notification->toArray(new stdClass)['points'] === $project->points
            && in_array('Retour : Très bon travail, les tests sont complets.', $message->introLines, true);
    });

    expect($submission->fresh()->graded_at)->not->toBeNull();
});

it('requires a grade within the project points and written feedback before validation', function (): void {
    $formation = Formation::factory()->create(['published_at' => now()->subMinute()]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Correction',
        'sort_order' => 1,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Projet noté sur dix',
        'points' => 10,
    ]);
    $submission = UserProjectSubmission::query()->create([
        'user_id' => User::factory()->create()->getKey(),
        'module_project_id' => $project->getKey(),
        'submission_url' => 'https://github.com/example/graded',
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ]);

    expect(fn () => $submission->update([
        'status' => UserProjectSubmission::STATUS_GRADED,
        'grade' => '11',
        'feedback' => 'Excellent.',
    ]))->toThrow(ValidationException::class);

    expect(fn () => $submission->update([
        'status' => UserProjectSubmission::STATUS_GRADED,
        'grade' => '9',
        'feedback' => null,
    ]))->toThrow(ValidationException::class);
});

it('allows a learner to resubmit after the trainer asks for changes', function (): void {
    projectSubmissionWebRiskAcceptsUrls();

    $formation = Formation::factory()->create([
        'is_active' => true,
        'price' => null,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Itération',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Prototype itératif',
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    UserProjectSubmission::query()->create([
        'user_id' => $user->getKey(),
        'module_project_id' => $project->getKey(),
        'submission_url' => 'https://github.com/example/first-version',
        'status' => UserProjectSubmission::STATUS_REJECTED,
        'feedback' => 'Ajoutez des libellés accessibles.',
        'submitted_at' => now()->subDay(),
        'graded_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(SubmitModuleProject::class, ['project' => $project])
        ->assertSee('Ajoutez des libellés accessibles.')
        ->set('submissionUrl', 'https://github.com/example/second-version')
        ->set('notes', 'Les libellés ont été ajoutés.')
        ->call('submit')
        ->assertHasNoErrors();

    $submission = UserProjectSubmission::query()->firstOrFail();

    expect($submission->status)->toBe(UserProjectSubmission::STATUS_SUBMITTED)
        ->and($submission->submission_url)->toBe('https://github.com/example/second-version')
        ->and($submission->notes)->toBe('Les libellés ont été ajoutés.')
        ->and($submission->feedback)->toBeNull()
        ->and($submission->grade)->toBeNull();
});

it('publishes the grade for a resubmitted project from the notification page and shows it to the learner', function (): void {
    projectSubmissionWebRiskAcceptsUrls();

    $trainer = User::factory()->create(['email_verified_at' => now()]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'is_active' => true,
        'price' => null,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Projet pratique',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Portail de demandes',
        'points' => 100,
        'is_mandatory' => true,
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $submission = UserProjectSubmission::query()->create([
        'user_id' => $learner->getKey(),
        'module_project_id' => $project->getKey(),
        'submission_url' => 'https://github.com/example/portal-v1',
        'status' => UserProjectSubmission::STATUS_REJECTED,
        'feedback' => 'Ajoutez le traitement des erreurs.',
        'submitted_at' => now()->subDay(),
        'graded_at' => now()->subDay(),
    ]);

    Livewire::actingAs($learner)
        ->test(SubmitModuleProject::class, ['project' => $project])
        ->set('submissionUrl', 'https://github.com/example/portal-v2')
        ->set('notes', 'Le traitement des erreurs est ajouté.')
        ->call('submit')
        ->assertHasNoErrors();

    $submission = $submission->fresh();

    expect($submission->status)->toBe(UserProjectSubmission::STATUS_SUBMITTED)
        ->and($submission->grade)->toBeNull()
        ->and($submission->feedback)->toBeNull();

    Livewire::actingAs($learner)
        ->test('pages::formations.project', ['formation' => $formation, 'project' => $project])
        ->call('setTab', 'correction')
        ->assertSee('Dépôt reçu le')
        ->assertSee('Votre travail attend encore la correction du formateur.');

    $notification = new DatabaseNotification;
    $notification->id = (string) Str::uuid();
    $notification->type = 'App\\Notifications\\ProjectSubmissionReceived';
    $notification->data = [
        'type' => 'project_submission_received',
        'submission_id' => $submission->getKey(),
        'participant_name' => $learner->name,
        'project_title' => $project->title,
        'formation_title' => $formation->title,
        'message' => 'Une nouvelle remise attend votre correction.',
    ];
    $trainer->notifications()->save($notification);

    $notificationPage = Livewire::actingAs($trainer)
        ->test('pages::notification-show', ['notificationId' => $notification->getKey()])
        ->assertSee('Attribuez une note')
        ->assertSee('Publier la correction');

    expect($notificationPage->html())->toContain('trainer-submission-review');

    Livewire::actingAs($trainer)
        ->test('pages::trainer-submission-review', [
            'submission' => (string) $submission->getKey(),
            'embedded' => true,
        ])
        ->set('grade', '80')
        ->set('feedback', 'Le projet corrigé répond aux objectifs.')
        ->call('publishGrade')
        ->assertHasNoErrors();

    expect($submission->fresh()->status)->toBe(UserProjectSubmission::STATUS_GRADED)
        ->and((float) $submission->fresh()->grade)->toBe(80.0)
        ->and($submission->fresh()->feedback)->toBe('Le projet corrigé répond aux objectifs.');

    Livewire::actingAs($learner)
        ->test('pages::formations.project', ['formation' => $formation, 'project' => $project])
        ->call('setTab', 'correction')
        ->assertSee('80,0 / 100 points')
        ->assertSee('Le projet corrigé répond aux objectifs.');
});

function projectSubmissionWebRiskAcceptsUrls(): void
{
    config([
        'cache.default' => 'array',
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([]),
    ]);
}
