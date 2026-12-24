<?php

namespace App\Actions\Assessments;

use App\Jobs\RunCodeSubmissionJob;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\AssessmentQuestion;
use App\Models\CodeSubmission;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Services\CompetitionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinalizeAssessmentAttempt
{
    public function handle(UserAssessmentAttempt $attempt, bool $onlyIfExpired = false): void
    {
        $codeSubmissions = [];

        DB::transaction(function () use ($attempt, $onlyIfExpired, &$codeSubmissions): void {
            $codeSubmissions = [];
            $lockedAttempt = UserAssessmentAttempt::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->status !== 'started') {
                return;
            }

            $lockedAttempt->loadMissing(['assessment.questions.options', 'answers', 'user']);

            if ($onlyIfExpired && ! $this->hasExpired($lockedAttempt)) {
                return;
            }

            $questions = $lockedAttempt->assessment->questions;

            if ($lockedAttempt->competition_announcement_id !== null && is_array($lockedAttempt->question_order)) {
                $questions = $questions->whereIn('id', $lockedAttempt->question_order)->values();
            }

            $answersByQuestion = $lockedAttempt->answers->keyBy('assessment_question_id');

            foreach ($questions as $question) {
                $answer = $answersByQuestion->get($question->getKey());

                if (! $answer instanceof UserAssessmentAnswer) {
                    $answer = $lockedAttempt->answers()->create([
                        'assessment_question_id' => $question->getKey(),
                        'answer_text' => null,
                        'is_correct' => false,
                        'points_awarded' => 0,
                    ]);
                }

                $answerText = $answer->answer_text;
                $isCorrect = false;
                $pointsAwarded = 0;

                if (in_array($question->type, [AssessmentQuestion::TYPE_MULTIPLE_CHOICE, 'qcm'], true)) {
                    $selectedOptionIds = $this->selectedOptionIds($question, $answerText);
                    $correctOptionIds = $question->options
                        ->where('is_correct', true)
                        ->pluck('id')
                        ->map(fn (mixed $optionId): string => (string) $optionId)
                        ->sort()
                        ->values()
                        ->all();

                    $isCorrect = $correctOptionIds !== [] && $selectedOptionIds === $correctOptionIds;
                    $pointsAwarded = $isCorrect ? (float) $question->points : 0;
                } elseif ($question->type === AssessmentQuestion::TYPE_TEXT) {
                    $acceptedAnswers = array_values(array_filter(
                        preg_split('/\R/u', (string) $question->accepted_answers, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                        fn (string $acceptedAnswer): bool => trim($acceptedAnswer) !== '',
                    ));

                    if (filled($answerText) && $acceptedAnswers !== []) {
                        $isCorrect = collect($acceptedAnswers)->contains(
                            fn (string $acceptedAnswer): bool => $this->normalizeAnswer($acceptedAnswer) === $this->normalizeAnswer((string) $answerText),
                        );
                        $pointsAwarded = $isCorrect ? (float) $question->points : 0;
                    } elseif (filled($answerText)) {
                        $isCorrect = null;
                    }
                } elseif (in_array($question->type, [AssessmentQuestion::TYPE_CODE_EDITOR, 'code'], true) && filled($answerText)) {
                    $submission = CodeSubmission::query()->create([
                        'user_id' => $lockedAttempt->user_id,
                        'assessment_id' => $lockedAttempt->assessment_id,
                        'assessment_question_id' => $question->getKey(),
                        'user_assessment_attempt_id' => $lockedAttempt->getKey(),
                        'source_code' => (string) $answerText,
                        'language' => 'php',
                        'status' => 'pending',
                    ]);

                    $answer->file_path = (string) $submission->getKey();
                    $answer->answer_text = null;
                    $answer->is_correct = null;
                    $answer->points_awarded = 0;
                    $answer->save();

                    if (config('services.judge0.enabled', false)) {
                        $codeSubmissions[] = $submission;
                    }

                    continue;
                }

                $answer->forceFill([
                    'is_correct' => $isCorrect,
                    'points_awarded' => $pointsAwarded,
                ])->save();
            }

            $lockedAttempt->forceFill([
                'status' => 'completed',
                'completed_at' => $lockedAttempt->completed_at ?? now(),
                'score' => null,
                'passed' => false,
            ])->save();

            $lockedAttempt->recalculateScore();

            if ($lockedAttempt->competition_announcement_id !== null) {
                $this->saveCompetitionSubmission($lockedAttempt, $questions);
            }
        }, attempts: 3);

        foreach ($codeSubmissions as $submission) {
            RunCodeSubmissionJob::dispatch($submission);
        }
    }

    private function hasExpired(UserAssessmentAttempt $attempt): bool
    {
        $inactiveSince = $attempt->last_activity_at ?? $attempt->started_at;

        if ($inactiveSince !== null && $inactiveSince->lessThanOrEqualTo(now()->subMinutes(2))) {
            return true;
        }

        $assessment = $attempt->assessment;

        if ($assessment->closes_at !== null && $assessment->closes_at->lessThanOrEqualTo(now())) {
            return true;
        }

        $durationMinutes = $assessment->duration_minutes;

        if ($attempt->competition_announcement_id !== null) {
            $competitionDuration = Announcement::query()
                ->whereKey($attempt->competition_announcement_id)
                ->value('competition_duration_minutes');

            $durationMinutes = $competitionDuration ?: $durationMinutes ?: 30;
        }

        return $durationMinutes !== null
            && $attempt->started_at !== null
            && $attempt->started_at->copy()->addMinutes((int) $durationMinutes)->lessThanOrEqualTo(now());
    }

    /**
     * @return array<int, string>
     */
    private function selectedOptionIds(AssessmentQuestion $question, ?string $answerText): array
    {
        if (blank($answerText)) {
            return [];
        }

        if ($question->allows_multiple_answers) {
            $decodedAnswer = json_decode($answerText, true);

            if (! is_array($decodedAnswer)) {
                return [];
            }

            $selectedOptionIds = array_values(array_unique(array_map('strval', $decodedAnswer)));
        } else {
            $selectedOptionIds = [(string) $answerText];
        }

        $validOptionIds = $question->options->modelKeys();

        if ($selectedOptionIds === [] || array_diff($selectedOptionIds, $validOptionIds) !== []) {
            return [];
        }

        sort($selectedOptionIds);

        return $selectedOptionIds;
    }

    private function normalizeAnswer(string $answer): string
    {
        $plainAnswer = html_entity_decode(strip_tags($answer), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalizedWhitespace = preg_replace('/\s+/u', ' ', trim($plainAnswer));

        return mb_strtolower($normalizedWhitespace ?? trim($plainAnswer));
    }

    /**
     * @param  Collection<int, AssessmentQuestion>  $questions
     */
    private function saveCompetitionSubmission(UserAssessmentAttempt $attempt, Collection $questions): void
    {
        $announcement = Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->whereKey($attempt->competition_announcement_id)
            ->first();
        $registration = $announcement?->registrationFor($attempt->user);

        if (! $announcement || ! $registration instanceof AnnouncementRegistration) {
            return;
        }

        $answersByQuestion = $attempt->answers()->get()->keyBy('assessment_question_id');
        $code = $questions
            ->filter(fn (AssessmentQuestion $question): bool => in_array($question->type, [AssessmentQuestion::TYPE_CODE_EDITOR, 'code'], true))
            ->map(function (AssessmentQuestion $question) use ($answersByQuestion): string {
                $answer = $answersByQuestion->get($question->getKey());

                if (filled($answer?->answer_text)) {
                    return (string) $answer->answer_text;
                }

                return $answer?->file_path
                    ? (string) CodeSubmission::query()->whereKey($answer->file_path)->value('source_code')
                    : '';
            })
            ->filter(fn (string $answer): bool => filled($answer))
            ->implode("\n\n// Question suivante\n\n");

        if (blank($code)) {
            $code = $answersByQuestion
                ->pluck('answer_text')
                ->filter(fn (mixed $answer): bool => is_string($answer) && filled($answer))
                ->implode("\n\n");
        }

        if (blank($code)) {
            return;
        }

        $registration->forceFill([
            'user_id' => $attempt->user_id,
            'competition_submission_title' => $announcement->title,
            'competition_submission_source' => $code,
            'competition_submission_description' => __('Copie issue de l’épreuve chronométrée.'),
            'competition_submission_submitted_at' => now(),
            'competition_pseudonym' => $registration->competition_pseudonym ?: 'Candidat '.strtoupper(substr(str_replace('-', '', (string) $registration->getKey()), 0, 6)),
            'competition_similarity_percent' => app(CompetitionService::class)->similarityPercent($announcement, $code),
            'competition_correction_status' => 'pending',
        ])->save();
    }
}
