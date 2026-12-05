<?php

namespace App\Livewire\Assessments;

use App\Jobs\RunCodeSubmissionJob;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\CodeSubmission;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Transition;
use Livewire\Component;

class TakeAssessment extends Component
{
    #[Locked]
    public Assessment $assessment;

    #[Locked]
    public UserAssessmentAttempt $attempt;

    #[Locked]
    public bool $showResults = false;

    #[Locked]
    public ?string $expandedAnswerId = null;

    public array $answers = [];

    public array $instantFeedback = [];

    public array $flaggedQuestions = [];

    #[Locked]
    public int $currentQuestionIndex = 0;

    public function mount(Assessment $assessment): void
    {
        $this->assessment = $assessment->load([
            'questions.options',
            'formation',
            'module.formation',
        ]);
        $this->authorizeAssessmentAccess();

        abort_unless($this->assessment->questions->isNotEmpty(), 404);

        $this->attempt = UserAssessmentAttempt::query()
            ->where('user_id', auth()->id())
            ->where('assessment_id', $assessment->id)
            ->latest('started_at')
            ->first() ?? UserAssessmentAttempt::create([
                'user_id' => auth()->id(),
                'assessment_id' => $assessment->id,
                'status' => 'started',
                'started_at' => now(),
            ]);

        if ($this->attempt->status === 'completed' || $this->attempt->status === 'graded') {
            $this->showResults = true;
            $this->attempt->loadMissing('answers');
            $firstAnswer = $this->attempt->answers->first();
            $this->expandedAnswerId = $firstAnswer ? (string) $firstAnswer->getKey() : null;

            return;
        }

        $this->attempt->loadMissing(['answers', 'codeSubmissions']);
        $savedAnswers = $this->attempt->answers->keyBy('assessment_question_id');

        foreach ($this->assessment->questions as $question) {
            $savedAnswer = $savedAnswers->get($question->getKey());
            $codeSubmission = $savedAnswer?->file_path
                ? $this->attempt->codeSubmissions->firstWhere('id', $savedAnswer->file_path)
                : null;

            $this->answers[$question->id] = $savedAnswer?->answer_text ?? $codeSubmission?->source_code ?? '';
        }
    }

    public function hydrate(): void
    {
        $this->loadAssessmentRelations();
    }

    public function toggleAnswer(string $answerId): void
    {
        $this->attempt->refresh();

        abort_unless(
            $this->showResults
                && $this->attempt->user_id === auth()->id()
                && $this->attempt->assessment_id === $this->assessment->getKey(),
            403,
        );

        $this->attempt->loadMissing('answers');

        $answerBelongsToAttempt = $this->attempt->answers->contains(
            fn (UserAssessmentAnswer $answer): bool => (string) $answer->getKey() === $answerId,
        );

        abort_unless($answerBelongsToAttempt, 404);

        $this->expandedAnswerId = $this->expandedAnswerId === $answerId ? null : $answerId;
    }

    public function submit(): void
    {
        $this->loadAssessmentRelations();
        $this->attempt->refresh();

        abort_unless(
            $this->attempt->user_id === auth()->id()
                && $this->attempt->assessment_id === $this->assessment->getKey(),
            403,
        );

        $this->authorizeAssessmentAccess();

        if ($this->attempt->status !== 'started') {
            Flux::toast(text: 'Cette évaluation a déjà été soumise.', variant: 'warning');
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        $timeExpired = $this->assessment->duration_minutes !== null
            && $this->attempt->started_at !== null
            && now()->greaterThanOrEqualTo($this->attempt->started_at->copy()->addMinutes((int) $this->assessment->duration_minutes));

        if (! $this->validateAnswers($timeExpired)) {
            return;
        }

        if ($timeExpired) {
            Flux::toast(heading: 'Temps écoulé', text: 'Vos réponses enregistrées ont été soumises automatiquement.', variant: 'warning');
        }

        foreach ($this->assessment->questions as $question) {
            $answerVal = $this->answers[$question->id] ?? null;
            $isCorrect = false;
            $points = 0;

            if (blank($answerVal)) {
                UserAssessmentAnswer::updateOrCreate(
                    [
                        'user_assessment_attempt_id' => $this->attempt->id,
                        'assessment_question_id' => $question->id,
                    ],
                    [
                        'answer_text' => null,
                        'file_path' => null,
                        'is_correct' => false,
                        'points_awarded' => 0,
                    ],
                );

                continue;
            }

            // Multiple choice / QCM
            if (in_array($question->type, ['qcm', 'multiple_choice'], true)) {
                $correctOption = $question->options->where('is_correct', true)->first();
                if ($correctOption && $correctOption->id == $answerVal) {
                    $isCorrect = true;
                    $points = $question->points;
                }

                UserAssessmentAnswer::updateOrCreate(
                    [
                        'user_assessment_attempt_id' => $this->attempt->id,
                        'assessment_question_id' => $question->id,
                    ],
                    [
                        'answer_text' => $answerVal,
                        'is_correct' => $isCorrect,
                        'points_awarded' => $points,
                    ]
                );

                continue;
            }

            // Text answers
            if ($question->type === 'text') {
                $acceptedAnswers = array_values(array_filter(
                    preg_split('/\R/u', (string) $question->accepted_answers, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                    fn (string $acceptedAnswer): bool => trim($acceptedAnswer) !== '',
                ));
                $hasAutomaticAnswer = $acceptedAnswers !== [];
                $isCorrect = $hasAutomaticAnswer
                    ? collect($acceptedAnswers)->contains(fn (string $acceptedAnswer): bool => $this->normalizeAnswer($acceptedAnswer) === $this->normalizeAnswer((string) $answerVal))
                    : null;
                $points = $isCorrect === true ? (int) $question->points : 0;

                UserAssessmentAnswer::updateOrCreate(
                    [
                        'user_assessment_attempt_id' => $this->attempt->id,
                        'assessment_question_id' => $question->id,
                    ],
                    [
                        'answer_text' => $answerVal,
                        'is_correct' => $isCorrect,
                        'points_awarded' => $points,
                    ]
                );

                continue;
            }

            // Code editor answers (TP / TD)
            if (in_array($question->type, ['code_editor', 'code'], true)) {
                // persist a CodeSubmission record and link it to the answer
                $submission = CodeSubmission::create([
                    'user_id' => $this->attempt->user_id,
                    'assessment_id' => $this->assessment->id,
                    'assessment_question_id' => $question->id,
                    'user_assessment_attempt_id' => $this->attempt->id,
                    'source_code' => (string) $answerVal,
                    'language' => 'php', // could be made configurable per question
                    'status' => 'pending',
                ]);

                // Save the answer record referencing the submission id in file_path for traceability
                UserAssessmentAnswer::updateOrCreate(
                    [
                        'user_assessment_attempt_id' => $this->attempt->id,
                        'assessment_question_id' => $question->id,
                    ],
                    [
                        'answer_text' => null,
                        'file_path' => $submission->id,
                        'is_correct' => null,
                        'points_awarded' => 0,
                    ]
                );

                // Dispatch the code submission for asynchronous execution.
                if (config('services.judge0.enabled', false)) {
                    RunCodeSubmissionJob::dispatch($submission);
                }

                continue;
            }

            // Fallback generic storage
            UserAssessmentAnswer::updateOrCreate(
                [
                    'user_assessment_attempt_id' => $this->attempt->id,
                    'assessment_question_id' => $question->id,
                ],
                [
                    'answer_text' => $answerVal,
                    'is_correct' => null,
                    'points_awarded' => 0,
                ]
            );
        }
        $this->attempt->update([
            'status' => 'completed',
            'completed_at' => now(),
            'score' => null,
            'passed' => false,
        ]);

        $this->attempt->recalculateScore();
        $this->attempt->refresh();
        $passed = $this->attempt->status === 'graded' && (bool) $this->attempt->passed;
        $passedRequiredAdmissionTest = $passed
            && $this->assessment->type === 'admission'
            && $this->assessment->formation?->requires_admission_test
            && (string) $this->assessment->formation?->admission_assessment_id === (string) $this->assessment->getKey();

        if ($passed && $this->assessment->module) {
            $module = $this->assessment->module;
            $moduleIsCompleted = UserModuleProgress::query()
                ->where('user_id', $this->attempt->user_id)
                ->where('formation_module_id', $module->getKey())
                ->where('status', 'completed')
                ->exists();

            if ($moduleIsCompleted) {
                $nextModule = $module->formation->modules()
                    ->where('is_active', true)
                    ->where('sort_order', '>', $module->sort_order)
                    ->orderBy('sort_order')
                    ->first();

                if ($nextModule) {
                    Flux::toast(heading: 'Module validé', text: 'Vous accédez maintenant au module suivant.', variant: 'success');
                    $this->redirectRoute('formations.show', [
                        'formation' => $module->formation->slug,
                        'module' => $nextModule->slug,
                    ], navigate: true);

                    return;
                }
            }
        }

        Flux::toast(
            text: $passedRequiredAdmissionTest
                ? 'Test réussi. Revenez à la formation pour finaliser votre inscription.'
                : 'Votre évaluation a été soumise avec succès.',
            variant: 'success',
        );
        $this->redirectRoute('assessments.take', $this->assessment, navigate: true);
    }

    #[Computed]
    public function answeredQuestions(): int
    {
        return $this->assessment->questions->filter(
            fn ($question): bool => filled($this->answers[$question->getKey()] ?? null),
        )->count();
    }

    #[Computed]
    public function progressPercentage(): int
    {
        $totalQuestions = $this->assessment->questions->count();

        return $totalQuestions === 0
            ? 0
            : (int) round(($this->answeredQuestions / $totalQuestions) * 100);
    }

    #[Computed]
    public function flaggedQuestionCount(): int
    {
        return $this->assessment->questions
            ->filter(fn ($question): bool => in_array((string) $question->getKey(), $this->flaggedQuestions, true))
            ->count();
    }

    #[Computed]
    public function moduleProgressCompleted(): bool
    {
        $module = $this->assessment->module;

        return $module !== null && UserModuleProgress::query()
            ->where('user_id', $this->attempt->user_id)
            ->where('formation_module_id', $module->getKey())
            ->where('status', 'completed')
            ->exists();
    }

    #[Computed]
    public function moduleHasPendingRequiredProjects(): bool
    {
        $module = $this->assessment->module;

        if (! $module) {
            return false;
        }

        $requiredProjectIds = $module->projects()
            ->where('is_mandatory', true)
            ->pluck('id');

        return $requiredProjectIds->isNotEmpty()
            && UserProjectSubmission::query()
                ->where('user_id', $this->attempt->user_id)
                ->whereIn('module_project_id', $requiredProjectIds)
                ->where('status', UserProjectSubmission::STATUS_GRADED)
                ->count() !== $requiredProjectIds->count();
    }

    #[Computed]
    public function moduleHasUnpassedAssessments(): bool
    {
        $module = $this->assessment->module;

        if (! $module) {
            return false;
        }

        $requiredAssessmentIds = $module->assessments()
            ->where('is_active', true)
            ->where('type', '!=', 'admission')
            ->pluck('id');

        return $requiredAssessmentIds->isNotEmpty()
            && UserAssessmentAttempt::query()
                ->where('user_id', $this->attempt->user_id)
                ->whereIn('assessment_id', $requiredAssessmentIds)
                ->where('status', 'graded')
                ->where('passed', true)
                ->distinct('assessment_id')
                ->count('assessment_id') !== $requiredAssessmentIds->count();
    }

    public function updatedAnswers(mixed $value, ?string $questionId = null): void
    {
        if ($questionId === null) {
            if (is_array($value)) {
                foreach ($value as $id => $answerValue) {
                    if (is_string($id)) {
                        $this->updatedAnswers($answerValue, $id);
                    }
                }
            }

            return;
        }

        $this->skipTransition();
        $this->resetValidation('answers.'.$questionId);

        $question = $this->assessment->questions->firstWhere('id', $questionId);

        abort_unless($question instanceof AssessmentQuestion, 404);

        if ($this->attempt->status !== 'started') {
            return;
        }

        if (blank($value)) {
            $this->attempt->answers()->where('assessment_question_id', $question->getKey())->delete();
            unset($this->instantFeedback[$questionId]);

            return;
        }

        $maxLength = in_array($question->type, ['code_editor', 'code'], true) ? 100_000 : 20_000;

        if (! is_string($value) || mb_strlen($value) > $maxLength) {
            throw ValidationException::withMessages([
                'answers.'.$questionId => 'La réponse dépasse la taille autorisée.',
            ]);
        }

        if (in_array($question->type, ['multiple_choice', 'qcm'], true)
            && ! $question->options->contains('id', $value)) {
            throw ValidationException::withMessages([
                'answers.'.$questionId => 'Choisissez une réponse proposée pour cette question.',
            ]);
        }

        $this->attempt->answers()->updateOrCreate(
            ['assessment_question_id' => $question->getKey()],
            [
                'answer_text' => $value,
                'file_path' => null,
                'is_correct' => null,
                'points_awarded' => 0,
            ],
        );

        if ($this->assessment->type === 'exam'
            || ! in_array($question->type, ['multiple_choice', 'qcm'], true)) {
            return;
        }

        $correctOption = $question->options->firstWhere('is_correct', true);
        $selectedOption = $question->options->firstWhere('id', $value);
        $isCorrect = $correctOption && $selectedOption && $correctOption->is($selectedOption);

        $this->instantFeedback[$questionId] = [
            'is_correct' => (bool) $isCorrect,
            'correct_answer' => $correctOption?->option_text,
        ];
    }

    public function goToQuestion(int $index): void
    {
        if ($index < 0 || $index >= $this->assessment->questions->count()) {
            $this->skipTransition();

            return;
        }

        if ($index === $this->currentQuestionIndex) {
            $this->skipTransition();

            return;
        }

        $this->transition(type: $index > $this->currentQuestionIndex ? 'forward' : 'backward');
        $this->currentQuestionIndex = $index;
    }

    public function toggleQuestionFlag(string $questionId): void
    {
        abort_unless($this->assessment->questions->contains('id', $questionId), 404);

        if (in_array($questionId, $this->flaggedQuestions, true)) {
            $this->flaggedQuestions = array_values(array_filter(
                $this->flaggedQuestions,
                fn (mixed $flaggedQuestionId): bool => (string) $flaggedQuestionId !== $questionId,
            ));

            return;
        }

        $this->flaggedQuestions[] = $questionId;
    }

    #[Transition(type: 'forward')]
    public function nextQuestion(): void
    {
        $nextQuestionIndex = $this->currentQuestionIndex + 1;

        if ($nextQuestionIndex >= $this->assessment->questions->count()) {
            $this->skipTransition();

            return;
        }

        $this->currentQuestionIndex = $nextQuestionIndex;
    }

    #[Transition(type: 'backward')]
    public function previousQuestion(): void
    {
        if ($this->currentQuestionIndex <= 0) {
            $this->skipTransition();

            return;
        }

        $this->currentQuestionIndex--;
    }

    private function normalizeAnswer(string $answer): string
    {
        $plainAnswer = html_entity_decode(strip_tags($answer), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalizedWhitespace = preg_replace('/\s+/u', ' ', trim($plainAnswer));

        return mb_strtolower($normalizedWhitespace ?? trim($plainAnswer));
    }

    public function retry(): void
    {
        $this->loadAssessmentRelations();
        $this->attempt->refresh();
        $this->authorizeAssessmentAccess();

        abort_unless(
            $this->attempt->user_id === auth()->id()
                && $this->attempt->assessment_id === $this->assessment->getKey()
                && $this->attempt->status === 'graded'
                && ! $this->attempt->passed,
            403,
        );

        $attemptCount = UserAssessmentAttempt::query()
            ->where('user_id', auth()->id())
            ->where('assessment_id', $this->assessment->getKey())
            ->count();

        if ($attemptCount >= max(1, (int) $this->assessment->attempts_limit)) {
            Flux::toast(heading: 'Tentatives épuisées', text: 'Vous avez utilisé toutes les tentatives autorisées.', variant: 'warning');

            return;
        }

        $this->attempt = UserAssessmentAttempt::create([
            'user_id' => auth()->id(),
            'assessment_id' => $this->assessment->getKey(),
            'status' => 'started',
            'started_at' => now(),
        ]);
        $this->answers = [];
        $this->instantFeedback = [];
        $this->flaggedQuestions = [];
        $this->currentQuestionIndex = 0;
        $this->showResults = false;

        foreach ($this->assessment->questions as $question) {
            $this->answers[$question->id] = '';
        }
    }

    private function authorizeAssessmentAccess(): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless($this->assessment->is_active, 404);

        $module = $this->assessment->module;
        $formation = $module?->formation ?? $this->assessment->formation;

        if ($module) {
            abort_unless($module->is_active, 404);
            abort_unless($module->prerequisitesSatisfiedFor((string) $user->getKey()), 403);

            if ($this->assessment->formation_id !== null) {
                abort_unless($module->formation_id === $this->assessment->formation_id, 404);
            }
        }

        if (! $formation) {
            return;
        }

        abort_unless(
            $formation->is_active && $formation->published_at !== null && $formation->published_at->lte(now()),
            404,
        );

        if ($module) {
            abort_unless($formation->canAccessModuleContent($module, $user), 403);
        }

        if ($this->assessment->type === 'admission' && $formation->requires_admission_test) {
            abort_unless(
                ! $module
                    && $this->assessment->formation_id === $formation->getKey()
                    && (string) $formation->admission_assessment_id === (string) $this->assessment->getKey(),
                404,
            );
            abort_unless($user->hasVerifiedEmail(), 403);

            return;
        }

        abort_unless($user->hasVerifiedEmail(), 403);
        abort_unless($formation->canAccessLearningContent($user), 403);

    }

    private function loadAssessmentRelations(): void
    {
        $this->assessment->loadMissing([
            'questions',
            'formation',
            'module.formation',
        ]);

        $this->assessment->questions->loadMissing('options');
    }

    private function validateAnswers(bool $allowMissing = false): bool
    {
        $questionIds = $this->assessment->questions
            ->map(fn (AssessmentQuestion $question): string => (string) $question->getKey())
            ->all();

        if (array_diff(array_keys($this->answers), $questionIds) !== []) {
            throw ValidationException::withMessages([
                'answers' => 'Les réponses contiennent des questions invalides.',
            ]);
        }

        foreach ($this->assessment->questions as $question) {
            $answer = $this->answers[$question->getKey()] ?? null;

            if (blank($answer)) {
                if ($allowMissing) {
                    continue;
                }

                $this->currentQuestionIndex = (int) $this->assessment->questions->search(
                    fn ($candidate): bool => $candidate->is($question),
                );
                Flux::toast(
                    heading: 'Réponse manquante',
                    text: 'Répondez à chaque question avant de soumettre.',
                    variant: 'warning',
                );

                return false;
            }

            if (in_array($question->type, ['multiple_choice', 'qcm'], true)) {
                if (! is_string($answer) || ! $question->options->contains('id', $answer)) {
                    throw ValidationException::withMessages([
                        'answers.'.$question->getKey() => 'Choisissez une réponse proposée pour cette question.',
                    ]);
                }

                continue;
            }

            $maxLength = $question->type === 'code_editor' ? 100_000 : 20_000;

            if (! is_string($answer) || mb_strlen($answer) > $maxLength) {
                throw ValidationException::withMessages([
                    'answers.'.$question->getKey() => 'La réponse dépasse la taille autorisée.',
                ]);
            }
        }

        return true;
    }

    public function render(): View
    {
        $this->loadAssessmentRelations();
        abort_unless(
            $this->attempt->user_id === auth()->id()
                && $this->attempt->assessment_id === $this->assessment->getKey(),
            403,
        );
        $this->authorizeAssessmentAccess();

        $attemptNumber = 1;
        $attemptsLimit = max(1, (int) $this->assessment->attempts_limit);
        $totalUserAttempts = UserAssessmentAttempt::query()
            ->where('user_id', $this->attempt->user_id)
            ->where('assessment_id', $this->assessment->getKey())
            ->count();

        if ($this->attempt->started_at) {
            $attemptNumber = UserAssessmentAttempt::query()
                ->where('user_id', $this->attempt->user_id)
                ->where('assessment_id', $this->assessment->getKey())
                ->where('started_at', '<=', $this->attempt->started_at)
                ->count();
        }

        $attemptsRemaining = max(0, $attemptsLimit - $totalUserAttempts);
        $remainingSeconds = null;

        if (! $this->showResults && $this->assessment->duration_minutes && $this->attempt->started_at) {
            $deadline = $this->attempt->started_at->copy()->addMinutes((int) $this->assessment->duration_minutes);
            $remainingSeconds = max(0, (int) now()->diffInSeconds($deadline, false));
        }

        if ($this->showResults) {
            $this->attempt->loadMissing(['answers.question.options', 'codeSubmissions']);
        }

        return view('livewire.assessments.take-assessment', [
            'formation' => $this->assessment->module?->formation ?? $this->assessment->formation,
            'attemptNumber' => $attemptNumber,
            'attemptsLimit' => $attemptsLimit,
            'attemptsRemaining' => $attemptsRemaining,
            'isAdmissionAssessment' => $this->assessment->type === 'admission',
            'remainingSeconds' => $remainingSeconds,
        ])
            ->layout('layouts.app', ['title' => $this->assessment->title]);
    }
}
