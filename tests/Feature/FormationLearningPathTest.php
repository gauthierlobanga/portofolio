<?php

use App\Actions\Formations\CompleteFormationModule;
use App\Jobs\RunCodeSubmissionJob;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\CodeSubmission;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Notifications\FormationModulePurchaseAdminAlert;
use App\Notifications\FormationModulePurchaseSubmitted;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('allows an enrolled learner to request access to a paid module in a free formation', function () {
    Notification::fake();

    $formation = Formation::factory()->create([
        'price' => null,
        'currency' => 'USD',
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module premium',
        'sort_order' => 1,
        'is_active' => true,
        'is_paid' => true,
        'price' => 25,
    ]);
    $user = User::factory()->create();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($user);

    $component = Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('openModulePurchase', $module->getKey())
        ->assertSet('showModulePurchaseModal', true)
        ->assertSet('purchaseModuleId', $module->getKey())
        ->set('modulePurchaseTermsAccepted', true)
        ->call('requestModulePurchase')
        ->assertSet('showModulePurchaseModal', false);

    $purchase = FormationModulePurchase::query()->firstOrFail();

    $component->assertRedirect(route('dashboard.billing', [
        'checkout' => 'module',
        'record' => $purchase->getKey(),
    ]));

    expect($purchase->amount)->toBe('25.00')
        ->and($purchase->payment_reference)->toBe('')
        ->and($purchase->payment_method)->toBeNull()
        ->and($purchase->terms_accepted_at)->not->toBeNull();

    Livewire::test('pages::billing')
        ->set('checkoutTargetType', 'module')
        ->set('checkoutRecordId', $purchase->getKey())
        ->set('paymentMethod', 'mobile_money')
        ->set('paymentProvider', 'mpesa')
        ->set('paymentReference', 'MM-TEST-123')
        ->call('submitUnifiedPayment')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('formation_module_purchases', [
        'formation_module_id' => $module->getKey(),
        'user_id' => $user->getKey(),
        'status' => FormationModulePurchase::STATUS_PENDING,
        'amount' => '25.00',
        'payment_method' => 'mobile_money',
        'payment_provider' => 'mpesa',
        'payment_reference' => 'MM-TEST-123',
    ]);

    Notification::assertSentTo($user, FormationModulePurchaseSubmitted::class);
    Notification::assertSentTo($admin, FormationModulePurchaseAdminAlert::class);
});

it('starts free formation registration before allowing a paid module purchase', function () {
    $formation = Formation::factory()->create([
        'price' => null,
        'delivery_mode' => 'online',
        'status' => 'planned',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module premium',
        'sort_order' => 1,
        'is_active' => true,
        'is_paid' => true,
        'price' => 25,
    ]);
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('openModulePurchase', $module->getKey())
        ->assertRedirect(route('formations.registration', ['formation' => $formation->slug]));
});

it('locks modules behind prerequisites and presents objectives and linked skills', function () {
    $formation = Formation::factory()->create([
        'price' => null,
        'delivery_mode' => 'online',
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $prerequisite = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Bases du parcours',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Mise en pratique',
        'description' => '<p>Atelier de mise en pratique.</p>',
        'sort_order' => 2,
        'is_active' => true,
        'prerequisite_module_id' => $prerequisite->getKey(),
        'objectives' => ['Construire une page accessible', 'Valider les interactions du parcours'],
    ]);
    $skill = Skill::query()->create(['name' => 'Accessibilité web']);
    $module->skills()->attach($skill->getKey());

    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation du module verrouillé',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);

    $this->actingAs($user);

    $this->get(route('assessments.take', $assessment))->assertForbidden();

    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'graded',
        'started_at' => now(),
        'completed_at' => now(),
        'score' => 100,
        'passed' => true,
    ]);

    app(CompleteFormationModule::class)($attempt);

    expect(UserModuleProgress::query()
        ->where('user_id', $user->getKey())
        ->where('formation_module_id', $module->getKey())
        ->exists())->toBeFalse();

    $page = Livewire::test('pages::formations.show', ['formation' => $formation])
        ->assertSee('Verrouillé')
        ->call('setModule', $module->getKey())
        ->assertSet('activeModule', null)
        ->assertHasErrors('module');

    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $prerequisite->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    $page->call('setModule', $module->getKey())
        ->assertSet('activeModule', $module->getKey())
        ->assertSee('Construire une page accessible')
        ->assertSee('Valider les interactions du parcours')
        ->assertSee('Accessibilité web')
        ->assertSee('Compétences travaillées');
});

it('resumes the learner at their most recently viewed project', function () {
    $formation = Formation::factory()->create([
        'price' => null,
        'delivery_mode' => 'online',
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module pratique',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Projet de synthèse',
        'description' => 'Réalisez le projet final.',
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('setProject', $project->getKey())
        ->assertSet('activeModule', $module->getKey())
        ->assertSet('activeProject', $project->getKey());

    $progress = UserModuleProgress::query()
        ->where('user_id', $user->getKey())
        ->where('formation_module_id', $module->getKey())
        ->firstOrFail();

    expect($progress->status)->toBe('in_progress')
        ->and($progress->last_accessed_at)->not->toBeNull()
        ->and($progress->last_accessed_project_id)->toBe($project->getKey());

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->assertSet('activeModule', $module->getKey())
        ->assertSet('activeProject', $project->getKey())
        ->assertSee('Projet de synthèse')
        ->assertSee('Réalisez le projet final.');
});

it('rejects cross-formation and cyclic module prerequisites', function () {
    $formation = Formation::factory()->create();
    $otherFormation = Formation::factory()->create();
    $firstModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module initial',
        'sort_order' => 1,
    ]);
    $secondModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module suivant',
        'sort_order' => 2,
        'prerequisite_module_id' => $firstModule->getKey(),
    ]);
    $otherModule = FormationModule::query()->create([
        'formation_id' => $otherFormation->getKey(),
        'title' => 'Autre formation',
        'sort_order' => 1,
    ]);

    expect(fn () => $firstModule->update(['prerequisite_module_id' => $secondModule->getKey()]))
        ->toThrow(ValidationException::class)
        ->and(fn () => $otherModule->update(['prerequisite_module_id' => $firstModule->getKey()]))
        ->toThrow(ValidationException::class);
});

it('completes a module after an asynchronous code assessment is graded', function () {
    Http::fake([
        '*' => Http::response([
            'stdout' => '42',
            'stderr' => null,
            'compile_output' => null,
            'status' => ['id' => 3, 'description' => 'Accepted'],
            'token' => 'judge0-learning-path',
            'expected_output' => '42',
        ], 200),
    ]);

    $formation = Formation::factory()->create(['price' => null]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation technique',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Exercice de code',
        'type' => 'tp',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Retourner 42',
        'type' => 'code_editor',
        'points' => 10,
    ]);
    $finalAssessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation finale',
        'type' => 'exam',
        'passing_score' => 70,
        'is_active' => true,
    ]);
    $user = User::factory()->create();
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'completed',
        'started_at' => now(),
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $finalAssessment->getKey(),
        'status' => 'graded',
        'started_at' => now(),
        'completed_at' => now(),
        'score' => 100,
        'passed' => true,
    ]);
    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $question->getKey(),
        'is_correct' => null,
        'points_awarded' => 0,
    ]);
    $submission = CodeSubmission::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'assessment_question_id' => $question->getKey(),
        'user_assessment_attempt_id' => $attempt->getKey(),
        'source_code' => 'echo 42;',
        'language' => 'php',
        'status' => 'pending',
    ]);

    RunCodeSubmissionJob::dispatchSync($submission);
    expect($submission->fresh()->passed)->toBeTrue()
        ->and($attempt->fresh()->passed)->toBeTrue()
        ->and(UserModuleProgress::query()
            ->where('user_id', $user->getKey())
            ->where('formation_module_id', $module->getKey())
            ->value('status'))->toBe('completed')
        ->and(FormationCertificate::query()->where('user_id', $user->getKey())->exists())->toBeTrue();
});
