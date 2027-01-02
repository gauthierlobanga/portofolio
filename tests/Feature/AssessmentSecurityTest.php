<?php

use App\Actions\Formations\IssueFormationCertificate;
use App\Livewire\Assessments\TakeAssessment;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Notifications\CertificatePublished;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('renders rich admission instructions with safe formatting and removes unsafe markup', function (): void {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
        'requires_admission_test' => false,
        'delivery_mode' => 'online',
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Test d’admission sécurisé',
        'description' => '<p>Texte <strong>formaté</strong> <a href="https://example.com">et lié</a>.</p><script>alert(1)</script>',
        'type' => 'admission',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $formation->update([
        'requires_admission_test' => true,
        'admission_assessment_id' => $assessment->getKey(),
    ]);
    AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question de contrôle',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'points' => 1,
    ]);

    actingAs(User::factory()->create());

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee('<strong>formaté</strong>', false)
        ->assertSee('<a href="https://example.com">et lié</a>', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('hides inactive or unpublished assessments', function () {
    $formation = Formation::factory()->create(['published_at' => null]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation brouillon',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('assessments.take', $assessment))
        ->assertNotFound();

    expect(UserAssessmentAttempt::query()->count())->toBe(0);
});

it('keeps the first completed assessment submission idempotent when the confirmation is sent again', function (): void {
    $assessment = Assessment::query()->create([
        'title' => 'Évaluation sans double envoi',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Votre réponse',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'accepted_answers' => 'GauDev',
        'points' => 1,
    ]);
    $user = User::factory()->create();
    actingAs($user);

    $component = Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->set('answers.'.$question->getKey(), 'GauDev')
        ->call('submit')
        ->assertRedirect(route('dashboard.assessments.result', [
            'assessment' => $assessment,
            'resultAttempt' => UserAssessmentAttempt::query()->firstOrFail(),
        ]));

    $component->call('submit')
        ->assertRedirect(route('dashboard.assessments.result', [
            'assessment' => $assessment,
            'resultAttempt' => UserAssessmentAttempt::query()->firstOrFail(),
        ]));

    expect(UserAssessmentAttempt::query()->count())->toBe(1)
        ->and(UserAssessmentAttempt::query()->firstOrFail()->status)->toBe('graded')
        ->and(UserAssessmentAttempt::query()->firstOrFail()->answers()->count())->toBe(1);
});

it('requires an approved and paid or free registration before a learner takes a course assessment', function () {
    $formation = Formation::factory()->create(['delivery_mode' => 'online', 'price' => 0]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation réservée',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'status' => FormationRegistration::STATUS_PENDING,
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
    ]);

    actingAs($user)
        ->get(route('assessments.take', $assessment))
        ->assertForbidden();
});

it('rejects an answer option belonging to a different question', function () {
    $formation = Formation::factory()->create(['delivery_mode' => 'online', 'price' => 0]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'QCM sécurisé',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question 1',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 1,
    ]);
    $otherQuestion = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question 2',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 1,
    ]);
    $foreignOption = AssessmentOption::query()->create([
        'assessment_question_id' => $otherQuestion->getKey(),
        'option_text' => 'Option non liée',
        'is_correct' => true,
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    actingAs($user);

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->set('answers', [$question->getKey() => $foreignOption->getKey()])
        ->call('submit')
        ->assertHasErrors(['answers.'.$question->getKey()]);

    expect(UserAssessmentAttempt::query()->firstOrFail()->status)->toBe('started');
});

it('does not reveal multiple choice correctness until the assessment results are shown', function () {
    $assessment = Assessment::query()->create([
        'title' => 'QCM sans correction immédiate',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Quelle option est correcte ?',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 1,
    ]);
    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Choix Alpha',
        'is_correct' => true,
    ]);
    $incorrectOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Choix Beta',
        'is_correct' => false,
    ]);
    $user = User::factory()->create();

    actingAs($user);

    $component = Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee('Quelle option est correcte ?')
        ->set('answers.'.$question->getKey(), $incorrectOption->getKey())
        ->assertDontSee('Bonne réponse')
        ->assertDontSee('Gardez ce point en tête')
        ->assertDontSee('Réponse attendue :');

    $attempt = UserAssessmentAttempt::query()->firstOrFail();
    $answer = $attempt->answers()->firstOrFail();

    expect($attempt->status)->toBe('started')
        ->and($answer->answer_text)->toBe((string) $incorrectOption->getKey())
        ->and($answer->is_correct)->toBeNull()
        ->and((int) $answer->points_awarded)->toBe(0);

    $component->call('submit')
        ->assertRedirect(route('dashboard.assessments.result', [
            'assessment' => $assessment,
            'resultAttempt' => $attempt,
        ]));

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee('Résultats de votre évaluation')
        ->assertSee('Cette réponse ne correspond pas à la correction attendue.');

    expect($answer->refresh()->is_correct)->toBeFalse()
        ->and($correctOption->is_correct)->toBeTrue();
});

it('limits a training assessment to two attempts and blocks a third attempt after both fail', function (): void {
    $assessment = Assessment::query()->create([
        'title' => 'Évaluation à deux tentatives',
        'type' => 'quiz',
        'attempts_limit' => 3,
        'passing_score' => 50,
        'is_active' => true,
    ]);
    AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question de contrôle',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'points' => 1,
    ]);
    $user = User::factory()->create(['is_active' => true]);

    expect($assessment->attempts_limit)->toBe(2);

    $component = Livewire::actingAs($user)
        ->test(TakeAssessment::class, ['assessment' => $assessment]);
    $firstAttempt = UserAssessmentAttempt::query()->firstOrFail();
    $firstAttempt->forceFill([
        'status' => 'graded',
        'passed' => false,
        'score' => 0,
        'completed_at' => now(),
    ])->save();

    $component->call('retry')->assertHasNoErrors();

    $secondAttempt = UserAssessmentAttempt::query()->latest('started_at')->firstOrFail();
    $secondAttempt->forceFill([
        'status' => 'graded',
        'passed' => false,
        'score' => 0,
        'completed_at' => now(),
    ])->save();

    $component->call('retry')->assertHasNoErrors();

    expect(UserAssessmentAttempt::query()
        ->where('user_id', $user->getKey())
        ->where('assessment_id', $assessment->getKey())
        ->whereNull('competition_announcement_id')
        ->count())->toBe(2);
});

it('does not pass an assessment while free-text answers still need review', function () {
    $formation = Formation::factory()->create(['delivery_mode' => 'online', 'price' => 0]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module évalué',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation mixte',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $choiceQuestion = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question à choix',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
    ]);
    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $choiceQuestion->getKey(),
        'option_text' => 'Bonne réponse',
        'is_correct' => true,
    ]);
    $textQuestion = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Expliquez votre démarche',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'points' => 1,
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    actingAs($user);

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->set('answers', [
            $choiceQuestion->getKey() => $correctOption->getKey(),
            $textQuestion->getKey() => 'Voici ma démarche.',
        ])
        ->call('submit');

    $attempt = UserAssessmentAttempt::query()->firstOrFail();

    expect($attempt->passed)->toBeFalse()
        ->and($attempt->status)->toBe('completed')
        ->and(UserModuleProgress::query()->count())->toBe(0);
});

it('marks a module complete after a learner passes its assessment', function () {
    $formation = Formation::factory()->create(['price' => 0, 'delivery_mode' => 'online']);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module validé',
        'slug' => 'module-valide',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $nextModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module suivant',
        'slug' => 'module-suivant',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation réussie',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question à choix',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
    ]);
    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Bonne réponse',
        'is_correct' => true,
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    actingAs($user);

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee(route('formations.learn', [
            'formation' => $formation->slug,
            'module' => $module->slug,
        ]), false)
        ->set('answers.'.$question->getKey(), $correctOption->getKey())
        ->call('submit')
        ->assertRedirect(route('dashboard.assessments.result', [
            'assessment' => $assessment,
            'resultAttempt' => UserAssessmentAttempt::query()->firstOrFail(),
        ]));

    $attempt = UserAssessmentAttempt::query()->firstOrFail();
    $progress = UserModuleProgress::query()->firstOrFail();

    expect($attempt->passed)->toBeTrue()
        ->and($attempt->status)->toBe('graded')
        ->and($progress->user_id)->toBe($user->getKey())
        ->and($progress->formation_module_id)->toBe($module->getKey())
        ->and($progress->status)->toBe('completed')
        ->and($progress->completed_at)->not->toBeNull()
        ->and(FormationCertificate::query()->count())->toBe(0);

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee(route('formations.learn', [
            'formation' => $formation->slug,
            'module' => $nextModule->slug,
        ]), false)
        ->assertSee('Commencer le module suivant');
});

it('issues one certificate only after every active module is completed', function () {
    $formation = Formation::factory()->create();
    $completedModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module terminé',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $remainingModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module à terminer',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    $inactiveModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module archivé',
        'sort_order' => 3,
        'is_active' => false,
    ]);
    $user = User::factory()->create();
    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PAID,
    ]);
    $pendingCertificate = FormationCertificate::query()->create([
        'formation_registration_id' => $registration->getKey(),
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'certificate_number' => 'P'.str_repeat('E', 31),
        'issued_at' => now(),
    ]);
    $finalExam = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Examen final',
        'type' => 'exam',
        'passing_score' => 80,
        'is_active' => true,
    ]);
    $finalExamAttempt = UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $finalExam->getKey(),
        'status' => 'graded',
        'score' => 79,
        'passed' => false,
        'completed_at' => now(),
    ]);
    $finalProject = ModuleProject::query()->create([
        'formation_module_id' => $completedModule->getKey(),
        'title' => 'Projet final',
        'points' => 10,
        'is_final_evidence' => true,
    ]);

    Notification::fake();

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

    $issueCertificate = app(IssueFormationCertificate::class);

    expect($issueCertificate($registration))->toBeNull()
        ->and(FormationCertificate::query()->count())->toBe(1)
        ->and($pendingCertificate->fresh()->published_at)->toBeNull();

    UserModuleProgress::query()->create([
        'user_id' => $user->getKey(),
        'formation_module_id' => $remainingModule->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    expect($issueCertificate($registration))->toBeNull();

    $finalProjectSubmission = UserProjectSubmission::query()->create([
        'user_id' => $user->getKey(),
        'module_project_id' => $finalProject->getKey(),
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ]);
    $finalProjectSubmission->update([
        'status' => UserProjectSubmission::STATUS_GRADED,
        'grade' => 10,
        'feedback' => 'Preuve finale évaluée.',
    ]);

    expect($issueCertificate($registration))->toBeNull();

    $finalExamAttempt->forceFill(['score' => 80, 'passed' => true])->saveQuietly();

    $certificate = $issueCertificate($registration);
    $sameCertificate = $issueCertificate($registration);

    expect($certificate)->toBeInstanceOf(FormationCertificate::class)
        ->and($certificate->is($pendingCertificate))->toBeTrue()
        ->and($certificate->published_at)->not->toBeNull()
        ->and($sameCertificate?->is($certificate))->toBeTrue()
        ->and(FormationCertificate::query()->count())->toBe(1);

    Notification::assertSentToTimes($user, CertificatePublished::class, 1);
});

it('does not mark a learning module complete after passing an admission assessment', function () {
    $formation = Formation::factory()->create([
        'status' => 'ongoing',
        'price' => null,
        'registration_deadline' => now()->addDay(),
        'delivery_mode' => 'online',
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module de cours',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Test d’admission',
        'type' => 'admission',
        'passing_score' => 50,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Question préalable',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
    ]);
    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Bonne réponse',
        'is_correct' => true,
    ]);
    $user = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    actingAs($user);

    Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->set('answers', [$question->getKey() => $correctOption->getKey()])
        ->call('submit');

    expect(UserAssessmentAttempt::query()->firstOrFail()->passed)->toBeTrue()
        ->and(UserModuleProgress::query()->count())->toBe(0)
        ->and(FormationRegistration::query()->where('user_id', $user->getKey())->exists())->toBeTrue();
});
