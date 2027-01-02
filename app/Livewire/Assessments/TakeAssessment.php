<?php

namespace App\Livewire\Assessments;

use App\Actions\Assessments\BuildAssessmentFeedback;
use App\Actions\Assessments\ExamRetakeAccess;
use App\Actions\Assessments\FinalizeAssessmentAttempt;
use App\Jobs\RunCodeSubmissionJob;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\CodeSubmission;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Notifications\CompetitionSubmissionReceived;
use App\Services\CompetitionService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Transition;
use Livewire\Attributes\Url;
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
    public bool $isDashboardResult = false;

    #[Locked]
    public bool $showStartToast = false;

    #[Url(as: 'competition')]
    public ?string $competitionId = null;

    public array $answers = [];

    public array $justifications = [];

    public array $flaggedQuestions = [];

    /**
     * @return array{
     *     headline: string,
     *     message: string,
     *     next_step: string,
     *     formation_title: ?string,
     *     module_title: ?string,
     *     assessment_title: string,
     *     score: float,
     *     passing_score: float,
     *     correct_answers: ?int,
     *     total_questions: int,
     *     focus_areas: list<string>
     * }|null
     */
    #[Computed]
    public function automatedFeedback(): ?array
    {
        if ($this->attempt->status !== 'graded' || $this->attempt->competition_announcement_id !== null) {
            return null;
        }

        $this->attempt->loadMissing('assessment.module');
        $assessment = $this->attempt->assessment;

        if ($assessment->type === 'admission' || ($assessment->module === null && $assessment->type !== 'exam')) {
            return null;
        }

        return $this->attempt->automated_feedback
            ?? app(BuildAssessmentFeedback::class)->execute($this->attempt);
    }

    #[Locked]
    public int $currentQuestionIndex = 0;

    public function mount(Assessment $assessment, ?UserAssessmentAttempt $resultAttempt = null): void
    {
        $this->assessment = $assessment->load([
            'questions.options',
            'formation',
            'module.formation',
        ]);
        abort_if(
            blank($this->competitionId)
                && Announcement::query()->where('competition_assessment_id', $assessment->getKey())->exists(),
            404,
        );

        if ($resultAttempt instanceof UserAssessmentAttempt) {
            $this->attempt = $resultAttempt;
            $this->isDashboardResult = true;
            $this->showResults = true;
            $this->authorizeAssessmentResultAccess();

            abort_unless($this->assessment->questions->isNotEmpty(), 404);

            $this->loadAssessmentRelations();
            $this->recalculateCompletedAttempt();
            $this->attempt->loadMissing('answers');

            return;
        }

        $this->authorizeAssessmentAccess();

        abort_unless($this->assessment->questions->isNotEmpty(), 404);

        $attemptQuery = UserAssessmentAttempt::query()
            ->where('user_id', auth()->id())
            ->where('assessment_id', $assessment->id);

        if (filled($this->competitionId)) {
            $attemptQuery->where('competition_announcement_id', $this->competitionId);
            $this->attempt = $attemptQuery->latest('started_at')->firstOrFail();
        } else {
            $existingAttempt = $attemptQuery->whereNull('competition_announcement_id')
                ->orderByRaw("CASE WHEN status = 'started' THEN 0 ELSE 1 END")
                ->latest('started_at')->first();

            if ($existingAttempt instanceof UserAssessmentAttempt) {
                if ($assessment->type === 'exam' && $existingAttempt->status !== 'started') {
                    $this->skipRender();
                    $this->redirectRoute('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $existingAttempt], navigate: true);

                    return;
                }

                $this->attempt = $existingAttempt;
            } else {
                if ($assessment->type === 'exam') {
                    $this->skipRender();
                    $this->redirectRoute('assessments.exams.show', $assessment, navigate: true);

                    return;
                }

                $this->attempt = DB::transaction(function () use ($assessment): UserAssessmentAttempt {
                    $lockedAssessment = Assessment::query()
                        ->whereKey($assessment->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();
                    $latestAttempt = UserAssessmentAttempt::query()
                        ->where('user_id', auth()->id())
                        ->where('assessment_id', $assessment->getKey())
                        ->whereNull('competition_announcement_id')
                        ->latest('started_at')
                        ->first();

                    if ($latestAttempt instanceof UserAssessmentAttempt) {
                        return $latestAttempt;
                    }

                    abort_unless($lockedAssessment->isAvailableFor(auth()->user()), 403, __('Cette évaluation est réservée aux apprenants inscrits et n’est pas ouverte.'));

                    $attemptCount = UserAssessmentAttempt::query()
                        ->where('user_id', auth()->id())
                        ->where('assessment_id', $assessment->getKey())
                        ->whereNull('competition_announcement_id')
                        ->count();
                    abort_unless($attemptCount < $lockedAssessment->initialAttemptsLimit(), 403, __('Toutes les tentatives autorisées ont été utilisées.'));

                    $questionIds = $lockedAssessment->questions()
                        ->orderBy('sort_order')
                        ->pluck('id')
                        ->map(static fn (mixed $id): string => (string) $id)
                        ->all();

                    if ($lockedAssessment->randomize_questions) {
                        shuffle($questionIds);
                    }

                    if ($lockedAssessment->question_pool_count !== null) {
                        $questionIds = array_slice($questionIds, 0, max(1, (int) $lockedAssessment->question_pool_count));
                    }

                    return UserAssessmentAttempt::query()->create([
                        'user_id' => auth()->id(),
                        'assessment_id' => $assessment->getKey(),
                        'status' => 'started',
                        'started_at' => now(),
                        'last_activity_at' => now(),
                        'question_order' => $questionIds === [] ? null : $questionIds,
                    ]);
                }, attempts: 3);
            }
        }

        $this->showStartToast = $this->attempt->status === 'started';

        $this->finalizeExpiredOrInactiveAttempt();

        $this->loadAssessmentRelations();
        $this->recalculateCompletedAttempt();

        if ($this->attempt->status === 'completed' || $this->attempt->status === 'graded') {
            $this->showResults = true;
            $this->attempt->loadMissing('answers');

            return;
        }

        abort_unless($this->assessment->availabilityState() !== 'upcoming', 403, __('Cette évaluation n’est pas encore ouverte.'));

        $this->attempt->loadMissing(['answers', 'codeSubmissions']);
        $savedAnswers = $this->attempt->answers->keyBy('assessment_question_id');

        foreach ($this->assessment->questions as $question) {
            $savedAnswer = $savedAnswers->get($question->getKey());
            $codeSubmission = $savedAnswer?->file_path
                ? $this->attempt->codeSubmissions->firstWhere('id', $savedAnswer->file_path)
                : null;

            $savedAnswerText = $savedAnswer?->answer_text;
            $this->answers[$question->id] = $question->allows_multiple_answers
                ? (json_decode((string) $savedAnswerText, true) ?: [])
                : ($savedAnswerText ?? $codeSubmission?->source_code ?? '');
            $this->justifications[$question->id] = $savedAnswer?->justification_text ?? '';
        }

        $durationMinutes = $this->durationMinutes();

        $durationExpired = $durationMinutes !== null
            && $this->attempt->started_at !== null
            && now()->greaterThanOrEqualTo($this->attempt->started_at->copy()->addMinutes($durationMinutes));

        if ($durationExpired || $this->assessment->availabilityState() === 'closed') {
            $this->submit();
        }
    }

    public function hydrate(): void
    {
        $this->loadAssessmentRelations();
        $this->finalizeExpiredOrInactiveAttempt();
        $this->touchAttemptActivity();
    }

    public function heartbeat(): void
    {
        $attempt = UserAssessmentAttempt::query()
            ->whereKey($this->attempt->getKey())
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->attempt = $attempt;

        $this->finalizeExpiredOrInactiveAttempt();

        if ($this->attempt->status !== 'started') {
            return;
        }

        $this->attempt->forceFill(['last_activity_at' => now()])->saveQuietly();
    }

    private function finalizeExpiredOrInactiveAttempt(): void
    {
        if ($this->attempt->status !== 'started') {
            return;
        }

        $lastActivityAt = $this->attempt->last_activity_at ?? $this->attempt->started_at;
        $wasInactive = $lastActivityAt !== null
            && $lastActivityAt->lessThanOrEqualTo(now()->subMinutes(2));

        if (! $wasInactive && ! $this->isAttemptPastDeadline()) {
            return;
        }

        app(FinalizeAssessmentAttempt::class)->handle($this->attempt, onlyIfExpired: true);
        $this->attempt->refresh();

        if ($this->attempt->status !== 'started') {
            $this->showResults = true;
            $this->attempt->loadMissing('answers');
        }
    }

    private function recalculateCompletedAttempt(): void
    {
        if ($this->attempt->status !== 'completed') {
            return;
        }

        $this->attempt->recalculateScore();
        $this->attempt->refresh();
    }

    private function touchAttemptActivity(): void
    {
        if ($this->attempt->status !== 'started') {
            return;
        }

        $lastActivityAt = $this->attempt->last_activity_at;

        if ($lastActivityAt !== null && $lastActivityAt->greaterThan(now()->subSeconds(20))) {
            return;
        }

        $this->attempt->forceFill(['last_activity_at' => now()])->saveQuietly();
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
            if ($this->attempt->competition_announcement_id !== null) {
                $this->redirectRoute('concours.show', $this->competitionAnnouncement(), navigate: true);
            } else {
                $this->redirectRoute('dashboard.assessments.result', [
                    'assessment' => $this->assessment,
                    'resultAttempt' => $this->attempt,
                ], navigate: true);
            }

            return;
        }

        $durationMinutes = $this->durationMinutes();
        $durationExpired = $durationMinutes !== null
            && $this->attempt->started_at !== null
            && now()->greaterThanOrEqualTo($this->attempt->started_at->copy()->addMinutes($durationMinutes));
        $timeExpired = $durationExpired || $this->assessment->availabilityState() === 'closed';

        if (! $this->validateAnswers(allowMissingAnswers: true, allowMissingJustifications: $timeExpired)) {
            return;
        }

        if ($timeExpired) {
            Flux::toast(heading: 'Temps écoulé', text: 'Vos réponses enregistrées ont été soumises automatiquement.', variant: 'warning');
        }

        $submitted = DB::transaction(function (): bool {
            $lockedAttempt = UserAssessmentAttempt::query()->whereKey($this->attempt->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedAttempt->status !== 'started') {
                return false;
            }

            $this->attempt = $lockedAttempt;
            $codeSubmissions = [];

            foreach ($this->assessment->questions as $question) {
                $answerVal = $this->answers[$question->id] ?? null;
                $justification = $question->allows_justification
                    ? trim((string) ($this->justifications[$question->id] ?? ''))
                    : null;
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
                            'justification_text' => $justification,
                            'file_path' => null,
                            'is_correct' => false,
                            'points_awarded' => 0,
                        ],
                    );

                    continue;
                }

                // Multiple choice / QCM
                if (in_array($question->type, ['qcm', 'multiple_choice'], true)) {
                    $selectedOptionIds = collect(is_array($answerVal) ? $answerVal : [$answerVal])
                        ->map(fn (mixed $optionId): string => (string) $optionId)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();
                    $correctOptionIds = $question->options
                        ->where('is_correct', true)
                        ->pluck('id')
                        ->map(fn (mixed $optionId): string => (string) $optionId)
                        ->sort()
                        ->values()
                        ->all();
                    $isCorrect = $correctOptionIds !== [] && $selectedOptionIds === $correctOptionIds;
                    $points = $isCorrect ? (int) $question->points : 0;
                    $storedAnswer = $question->allows_multiple_answers
                        ? json_encode($selectedOptionIds, JSON_THROW_ON_ERROR)
                        : (string) ($selectedOptionIds[0] ?? '');

                    UserAssessmentAnswer::updateOrCreate(
                        [
                            'user_assessment_attempt_id' => $this->attempt->id,
                            'assessment_question_id' => $question->id,
                        ],
                        [
                            'answer_text' => $storedAnswer,
                            'justification_text' => $justification,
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
                            'justification_text' => $justification,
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
                            'justification_text' => $justification,
                            'file_path' => $submission->id,
                            'is_correct' => null,
                            'points_awarded' => 0,
                        ]
                    );

                    // Dispatch the code submission for asynchronous execution.
                    if (config('services.judge0.enabled', false)) {
                        $codeSubmissions[] = $submission;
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
                        'justification_text' => $justification,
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

            if (filled($this->competitionId)) {
                $this->saveCompetitionSubmission();
            }

            foreach ($codeSubmissions as $submission) {
                RunCodeSubmissionJob::dispatch($submission)->afterCommit();
            }

            return true;
        }, attempts: 3);

        $this->attempt->refresh();

        if (! $submitted && $this->attempt->competition_announcement_id === null) {
            $this->redirectRoute('dashboard.assessments.result', [
                'assessment' => $this->assessment,
                'resultAttempt' => $this->attempt,
            ], navigate: true);

            return;
        }

        if (filled($this->competitionId)) {
            Flux::toast(heading: 'Épreuve envoyée', text: 'Votre copie a été transmise au jury.', variant: 'success');
            $this->redirectRoute('concours.show', $this->competitionAnnouncement(), navigate: true);

            return;
        }

        $passed = $this->attempt->status === 'graded' && (bool) $this->attempt->passed;
        $passedRequiredAdmissionTest = $passed
            && $this->assessment->type === 'admission'
            && $this->assessment->formation_id !== null
            && $this->assessment->formation->requires_admission_test
            && (string) $this->assessment->formation->admission_assessment_id === (string) $this->assessment->getKey();

        if ($passedRequiredAdmissionTest) {
            $formation = $this->assessment->formation;

            Flux::toast(
                text: 'Test réussi. Vous pouvez maintenant finaliser votre inscription.',
                variant: 'success',
            );

            if ($this->attempt->user->hasActivePremiumSubscription()) {
                $this->redirectRoute('formations.learn', ['formation' => $formation->slug], navigate: true);

                return;
            }

            $this->redirectRoute('formations.registration', ['formation' => $formation->slug], navigate: true);

            return;
        }

        $module = $this->assessment->module;
        $requiredProjectToSubmit = $module?->projects()
            ->where('is_mandatory', true)
            ->whereDoesntHave('submissions', fn ($query) => $query
                ->where('user_id', $this->attempt->user_id)
                ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED]))
            ->orderBy('created_at')
            ->first();

        if ($requiredProjectToSubmit instanceof ModuleProject && $this->assessment->type !== 'exam') {
            Flux::toast(
                heading: 'Projet obligatoire à remettre',
                text: 'Votre évaluation est terminée. Remettez le projet demandé pour poursuivre votre parcours.',
                variant: 'warning',
            );
            $this->redirectRoute('formations.projects.show', [
                'formation' => $module->formation->slug,
                'project' => $requiredProjectToSubmit->slug,
                'evaluation' => $this->attempt->getKey(),
            ], navigate: true);

            return;
        }

        Flux::toast(
            text: 'Votre évaluation a été soumise avec succès.',
            variant: 'success',
        );

        $this->redirectRoute('dashboard.assessments.result', [
            'assessment' => $this->assessment,
            'resultAttempt' => $this->attempt,
        ], navigate: true);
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

        if ($this->isAttemptPastDeadline()) {
            $this->submit();

            return;
        }

        if (blank($value)) {
            $this->attempt->answers()->where('assessment_question_id', $question->getKey())->delete();

            return;
        }

        if (in_array($question->type, ['multiple_choice', 'qcm'], true) && $question->allows_multiple_answers) {
            if (! is_array($value)) {
                throw ValidationException::withMessages([
                    'answers.'.$questionId => 'Sélectionnez une ou plusieurs options proposées.',
                ]);
            }

            $value = array_values(array_unique(array_map('strval', $value)));
            $hasInvalidOption = array_diff($value, $question->options->modelKeys()) !== [];

            if ($hasInvalidOption || count($value) > $question->options->count()) {
                throw ValidationException::withMessages([
                    'answers.'.$questionId => 'Choisissez uniquement des options proposées pour cette question.',
                ]);
            }

            $this->answers[$questionId] = $value;
        } elseif (! is_string($value)) {
            throw ValidationException::withMessages([
                'answers.'.$questionId => 'La réponse envoyée n’est pas valide.',
            ]);
        } else {
            $maxLength = in_array($question->type, ['code_editor', 'code'], true) ? 100_000 : 20_000;

            if (mb_strlen($value) > $maxLength) {
                throw ValidationException::withMessages([
                    'answers.'.$questionId => 'La réponse dépasse la taille autorisée.',
                ]);
            }
        }

        if (in_array($question->type, ['multiple_choice', 'qcm'], true)
            && ! $question->allows_multiple_answers
            && ! $question->options->contains('id', $value)) {
            throw ValidationException::withMessages([
                'answers.'.$questionId => 'Choisissez une réponse proposée pour cette question.',
            ]);
        }

        $storedAnswer = $question->allows_multiple_answers
            ? json_encode($this->answers[$questionId] ?? [], JSON_THROW_ON_ERROR)
            : $value;

        $this->attempt->answers()->updateOrCreate(
            ['assessment_question_id' => $question->getKey()],
            [
                'answer_text' => $storedAnswer,
                'justification_text' => $question->allows_justification
                    ? trim((string) ($this->justifications[$questionId] ?? '')) ?: null
                    : null,
                'file_path' => null,
                'is_correct' => null,
                'points_awarded' => 0,
            ],
        );
    }

    public function updatedJustifications(mixed $value, ?string $questionId = null): void
    {
        if ($questionId === null) {
            return;
        }

        $question = $this->assessment->questions->firstWhere('id', $questionId);
        abort_unless($question instanceof AssessmentQuestion && $question->allows_justification, 404);

        if (! is_string($value) || mb_strlen($value) > 10_000) {
            throw ValidationException::withMessages([
                'justifications.'.$questionId => 'La justification dépasse la taille autorisée.',
            ]);
        }

        if ($this->attempt->status !== 'started') {
            return;
        }

        if ($this->isAttemptPastDeadline()) {
            $this->submit();

            return;
        }

        $this->attempt->answers()->updateOrCreate(
            ['assessment_question_id' => $question->getKey()],
            [
                'answer_text' => $question->allows_multiple_answers
                    ? json_encode($this->answers[$questionId] ?? [], JSON_THROW_ON_ERROR)
                    : (is_string($this->answers[$questionId] ?? null) ? $this->answers[$questionId] : null),
                'justification_text' => trim($value) ?: null,
                'file_path' => null,
                'is_correct' => null,
                'points_awarded' => 0,
            ],
        );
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

        if (filled($this->competitionId)) {
            Flux::toast(heading: 'Tentatives épuisées', text: 'Vous avez utilisé toutes les tentatives autorisées.', variant: 'warning');

            return;
        }

        if ($this->assessment->type === 'exam') {
            $this->redirectRoute('assessments.exams.show', $this->assessment, navigate: true);

            return;
        }

        $newAttempt = DB::transaction(function (): ?UserAssessmentAttempt {
            $lockedAssessment = Assessment::query()
                ->whereKey($this->assessment->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $attemptCount = UserAssessmentAttempt::query()
                ->where('user_id', auth()->id())
                ->where('assessment_id', $lockedAssessment->getKey())
                ->whereNull('competition_announcement_id')
                ->count();

            if ($attemptCount >= $lockedAssessment->initialAttemptsLimit()) {
                return null;
            }

            abort_unless($lockedAssessment->isAvailableFor(auth()->user()), 403, __('Cette évaluation n’est pas ouverte aux nouvelles tentatives.'));

            return UserAssessmentAttempt::query()->create([
                'user_id' => auth()->id(),
                'assessment_id' => $lockedAssessment->getKey(),
                'status' => 'started',
                'started_at' => now(),
                'last_activity_at' => now(),
            ]);
        }, attempts: 3);

        if (! $newAttempt instanceof UserAssessmentAttempt) {
            Flux::toast(heading: 'Tentatives épuisées', text: 'Vous avez utilisé toutes les tentatives autorisées.', variant: 'warning');

            return;
        }

        $this->attempt = $newAttempt;
        $this->competitionId = null;
        $this->answers = [];
        $this->justifications = [];
        $this->flaggedQuestions = [];
        $this->currentQuestionIndex = 0;
        $this->showResults = false;
        $this->showStartToast = true;

        if ($this->isDashboardResult) {
            $this->redirectRoute('assessments.take', $this->assessment, navigate: true);

            return;
        }

        foreach ($this->assessment->questions as $question) {
            $this->answers[$question->id] = $question->allows_multiple_answers ? [] : '';
            $this->justifications[$question->id] = '';
        }
    }

    private function authorizeAssessmentResultAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
                && $user->is_active
                && $user->hasVerifiedEmail()
                && (string) $this->attempt->user_id === (string) $user->getKey()
                && (string) $this->attempt->assessment_id === (string) $this->assessment->getKey()
                && $this->attempt->competition_announcement_id === null
                && in_array($this->attempt->status, ['completed', 'graded'], true),
            404,
        );
    }

    private function authorizeAssessmentAccess(): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless($this->assessment->is_active, 404);

        if (filled($this->competitionId)) {
            $announcement = $this->competitionAnnouncement();
            abort_unless($announcement->is_active && $announcement->competition_assessment_id === $this->assessment->getKey(), 404);
            abort_unless(($announcement->competition_submission_deadline ?? $announcement->event_ends_at)?->isFuture() ?? true, 410);
            $registration = $announcement->registrationFor($user);
            abort_unless(
                $user->is_active
                    && $user->hasVerifiedEmail()
                    && $registration instanceof AnnouncementRegistration
                    && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                    && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                    && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email)),
                403,
            );

            return;
        }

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

        if ($this->assessment->type === 'exam') {
            abort_unless(app(ExamRetakeAccess::class)->prerequisitesSatisfied($this->assessment, $user), 403);
        }

        if ($formation->delivery_mode === 'in_person' && $this->assessment->type !== 'admission') {
            abort_unless($this->assessment->hasActiveParticipant($user), 403);
        }

    }

    private function loadAssessmentRelations(): void
    {
        $this->assessment->loadMissing([
            'questions',
            'formation',
            'module.formation',
        ]);

        foreach ($this->assessment->questions as $question) {
            $question->loadMissing('options');
        }

        if ($this->attempt instanceof UserAssessmentAttempt && is_array($this->attempt->question_order)) {
            $questions = $this->assessment->questions->keyBy(fn (AssessmentQuestion $question): string => (string) $question->getKey());
            $orderedQuestions = collect($this->attempt->question_order)
                ->map(fn (string $questionId): ?AssessmentQuestion => $questions->get($questionId))
                ->filter()
                ->values();
            abort_unless($orderedQuestions->isNotEmpty(), 404);
            $this->assessment->setRelation('questions', $orderedQuestions);
        }
    }

    private function competitionAnnouncement(): Announcement
    {
        abort_unless(filled($this->competitionId), 404);

        return Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->whereKey($this->competitionId)
            ->firstOrFail();
    }

    private function durationMinutes(): ?int
    {
        if (filled($this->competitionId)) {
            return max(1, (int) ($this->competitionAnnouncement()->competition_duration_minutes ?: $this->assessment->duration_minutes ?: 30));
        }

        return $this->assessment->duration_minutes === null ? null : (int) $this->assessment->duration_minutes;
    }

    private function isAttemptPastDeadline(): bool
    {
        if ($this->assessment->availabilityState() === 'closed') {
            return true;
        }

        $durationMinutes = $this->durationMinutes();

        return $durationMinutes !== null
            && $this->attempt->started_at !== null
            && now()->greaterThanOrEqualTo($this->attempt->started_at->copy()->addMinutes($durationMinutes));
    }

    private function saveCompetitionSubmission(): void
    {
        $user = auth()->user();
        $announcement = $this->competitionAnnouncement();
        abort_unless($user instanceof User, 403);
        $registration = $announcement->registrationFor($user);
        abort_unless($registration instanceof AnnouncementRegistration, 403);

        $code = collect($this->assessment->questions)
            ->filter(fn (AssessmentQuestion $question): bool => in_array($question->type, ['code_editor', 'code'], true))
            ->map(fn (AssessmentQuestion $question): string => (string) ($this->answers[$question->getKey()] ?? ''))
            ->filter(fn (string $answer): bool => filled($answer))
            ->implode("\n\n// Question suivante\n\n");

        if (blank($code)) {
            $code = collect($this->assessment->questions)
                ->map(fn (AssessmentQuestion $question): string => (string) ($this->answers[$question->getKey()] ?? ''))
                ->filter(fn (string $answer): bool => filled($answer))
                ->implode("\n\n");
        }

        abort_unless(filled($code), 422, __('Répondez à au moins une question avant d’envoyer la copie.'));
        $registration->forceFill([
            'user_id' => $user->getKey(),
            'competition_submission_title' => $announcement->title,
            'competition_submission_source' => $code,
            'competition_submission_description' => __('Copie issue de l’épreuve chronométrée.'),
            'competition_submission_submitted_at' => now(),
            'competition_pseudonym' => $registration->competition_pseudonym ?: 'Candidat '.strtoupper(substr(str_replace('-', '', (string) $registration->getKey()), 0, 6)),
            'competition_similarity_percent' => app(CompetitionService::class)->similarityPercent($announcement, $code),
            'competition_correction_status' => 'pending',
        ])->save();

        $trainer = $announcement->creator;

        if ($trainer instanceof User && $trainer->is_active) {
            Notification::send([$trainer], new CompetitionSubmissionReceived($announcement, $registration));
        }
    }

    private function validateAnswers(bool $allowMissingAnswers = false, bool $allowMissingJustifications = false): bool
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
                if ($allowMissingAnswers) {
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

            if ($question->requires_justification
                && blank($this->justifications[$question->getKey()] ?? null)
                && ! $allowMissingJustifications) {
                $this->currentQuestionIndex = (int) $this->assessment->questions->search(
                    fn ($candidate): bool => $candidate->is($question),
                );
                Flux::toast(
                    heading: 'Justification manquante',
                    text: 'Ajoutez une justification avant de soumettre cette question.',
                    variant: 'warning',
                );

                return false;
            }

            if (in_array($question->type, ['multiple_choice', 'qcm'], true)) {
                $selectedOptionIds = $question->allows_multiple_answers
                    ? (is_array($answer) ? array_map('strval', $answer) : [])
                    : (is_string($answer) ? [$answer] : []);
                $hasInvalidOption = array_diff($selectedOptionIds, $question->options->modelKeys()) !== [];

                if ($selectedOptionIds === [] || $hasInvalidOption) {
                    throw ValidationException::withMessages([
                        'answers.'.$question->getKey() => 'Choisissez uniquement les options proposées pour cette question.',
                    ]);
                }

                continue;
            }

            $maxLength = in_array($question->type, ['code_editor', 'code'], true) ? 100_000 : 20_000;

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

        if ($this->isDashboardResult) {
            $this->authorizeAssessmentResultAccess();
        } else {
            $this->authorizeAssessmentAccess();
        }

        $attemptNumber = 1;
        $attemptsLimit = $this->assessment->initialAttemptsLimit();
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

        if (! $this->showResults && $this->attempt->started_at) {
            $durationMinutes = $this->durationMinutes();
            $deadline = $durationMinutes === null
                ? null
                : $this->attempt->started_at->copy()->addMinutes($durationMinutes);

            if ($this->assessment->closes_at !== null
                && ($deadline === null || $this->assessment->closes_at->lessThan($deadline))) {
                $deadline = $this->assessment->closes_at->copy();
            }

            if ($deadline !== null) {
                $remainingSeconds = max(0, (int) now()->diffInSeconds($deadline, false));
            }
        }

        if ($this->showResults) {
            $this->attempt->loadMissing(['answers.question.options', 'codeSubmissions']);
        }

        $suggestedNextModule = null;

        if ($this->showResults && $this->attempt->passed && $this->assessment->module && $this->moduleProgressCompleted) {
            $module = $this->assessment->module;
            $formation = $module->formation;

            $suggestedNextModule = $formation->modules()
                ->where('is_active', true)
                ->where('sort_order', '>', $module->sort_order)
                ->orderBy('sort_order')
                ->first();
        }

        return view('livewire.assessments.take-assessment', [
            'formation' => $this->assessment->module?->formation ?? $this->assessment->formation,
            'attemptNumber' => $attemptNumber,
            'attemptsLimit' => $attemptsLimit,
            'attemptsRemaining' => $attemptsRemaining,
            'isAdmissionAssessment' => $this->assessment->type === 'admission',
            'remainingSeconds' => $remainingSeconds,
            'suggestedNextModule' => $suggestedNextModule,
        ])
            ->layout($this->assessment->type === 'exam' && ! $this->showResults && $this->competitionId === null
                ? 'layouts.exam' : 'layouts.app', ['title' => $this->assessment->title]);
    }
}
