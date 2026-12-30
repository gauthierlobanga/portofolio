<?php

use App\Livewire\Assessments\TakeAssessment;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Notifications\AssessmentAttemptReviewed;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('shows the learner their graded assessment score and instructor feedback', function (): void {
    $assessment = Assessment::query()->create([
        'title' => 'Évaluation d’accessibilité',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);
    AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Comment vérifier un formulaire au clavier ?',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'points' => 10,
    ]);
    $user = User::factory()->create();
    UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'graded',
        'started_at' => now()->subHour(),
        'completed_at' => now()->subMinute(),
        'score' => 92.5,
        'passed' => true,
        'feedback' => 'Bonne analyse, ajoute un contrôle du contraste.',
    ]);

    Livewire::actingAs($user)
        ->test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee('Résultats de votre évaluation')
        ->assertSee('92,50 %')
        ->assertSee('Bonne analyse, ajoute un contrôle du contraste.')
        ->assertDontSee('Soumettre l’évaluation');
});

it('recalculates a completed multiple-choice attempt when the learner opens results', function (): void {
    $assessment = Assessment::query()->create([
        'title' => 'Évaluation Inertia',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Relier pages et contrôleurs avec Inertia',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
    ]);
    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Utiliser les contrôleurs Laravel et les pages Inertia.',
        'sort_order' => 1,
        'is_correct' => true,
    ]);
    $user = User::factory()->create();
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'completed',
        'started_at' => now()->subMinute(),
        'completed_at' => now(),
    ]);
    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $question->getKey(),
        'answer_text' => (string) $correctOption->getKey(),
        'is_correct' => null,
        'points_awarded' => 0,
    ]);

    Notification::fake();

    Livewire::actingAs($user)
        ->test(TakeAssessment::class, ['assessment' => $assessment, 'resultAttempt' => $attempt])
        ->assertSee('100,00 %')
        ->assertDontSee('Correction en cours');

    expect($attempt->fresh()->status)->toBe('graded')
        ->and((float) $attempt->fresh()->score)->toBe(100.0)
        ->and($attempt->fresh()->passed)->toBeTrue();
});

it('notifies the learner when manual assessment grading is completed', function (): void {
    $assessment = Assessment::query()->create([
        'title' => 'Évaluation écrite',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Présentez votre démarche.',
        'type' => AssessmentQuestion::TYPE_TEXT,
        'points' => 10,
    ]);
    $user = User::factory()->create();
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $user->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'completed',
        'started_at' => now()->subHour(),
        'completed_at' => now()->subMinute(),
        'passed' => false,
    ]);
    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $question->getKey(),
        'answer_text' => 'Je teste le parcours sans souris.',
        'is_correct' => false,
        'points_awarded' => 8,
    ]);

    Notification::fake();

    $attempt->feedback = 'Bonne réponse. Ajoutez une vérification avec un lecteur d’écran.';
    $attempt->recalculateScore();

    $attempt->refresh();

    expect($attempt->status)->toBe('graded')
        ->and((float) $attempt->score)->toBe(80.0)
        ->and($attempt->passed)->toBeTrue();

    Notification::assertSentTo($user, AssessmentAttemptReviewed::class, function (AssessmentAttemptReviewed $notification) use ($assessment): bool {
        $data = $notification->toArray(new stdClass);

        return $data['assessment_id'] === $assessment->getKey()
            && $data['score'] !== null
            && $data['passed'] === true
            && $data['feedback'] === 'Bonne réponse. Ajoutez une vérification avec un lecteur d’écran.';
    });
});
