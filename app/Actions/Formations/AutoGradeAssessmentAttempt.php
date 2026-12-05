<?php

namespace App\Actions\Formations;

use App\Models\CodeSubmission;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use Illuminate\Support\Str;

class AutoGradeAssessmentAttempt
{
    public function execute(UserAssessmentAttempt $attempt, bool $overwriteManual = false): UserAssessmentAttempt
    {
        $attempt->loadMissing(['assessment.questions.options', 'answers', 'codeSubmissions']);

        $questions = $attempt->assessment?->questions ?? collect();
        $answersByQuestion = $attempt->answers->keyBy('assessment_question_id');
        $codeSubmissions = $attempt->codeSubmissions->keyBy('id');

        foreach ($questions as $question) {
            /** @var UserAssessmentAnswer|null $answer */
            $answer = $answersByQuestion->get($question->getKey());

            if (! $answer) {
                UserAssessmentAnswer::query()->create([
                    'user_assessment_attempt_id' => $attempt->getKey(),
                    'assessment_question_id' => $question->getKey(),
                    'answer_text' => null,
                    'is_correct' => false,
                    'points_awarded' => 0,
                ]);

                continue;
            }

            if (! $overwriteManual && $answer->is_correct !== null && $question->type === 'text' && blank($question->accepted_answers)) {
                continue;
            }

            if (in_array($question->type, ['multiple_choice', 'qcm'], true)) {
                $correctOption = $question->options->firstWhere('is_correct', true);
                $isCorrect = $correctOption !== null && (string) $answer->answer_text === (string) $correctOption->getKey();
                $answer->update([
                    'is_correct' => $isCorrect,
                    'points_awarded' => $isCorrect ? $question->points : 0,
                ]);

                continue;
            }

            if ($question->type === 'text') {
                $acceptedAnswers = array_values(array_filter(
                    preg_split('/\R/u', (string) $question->accepted_answers, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                    fn (string $value): bool => trim($value) !== '',
                ));

                if ($acceptedAnswers === []) {
                    continue;
                }

                $normalizedGiven = Str::lower(Str::squish((string) ($answer->answer_text ?? '')));
                $isCorrect = $normalizedGiven !== '' && collect($acceptedAnswers)->contains(
                    fn (string $expected): bool => Str::lower(Str::squish($expected)) === $normalizedGiven,
                );

                $answer->update([
                    'is_correct' => $isCorrect,
                    'points_awarded' => $isCorrect ? $question->points : 0,
                ]);

                continue;
            }

            if (in_array($question->type, ['code_editor', 'code'], true)) {
                /** @var CodeSubmission|null $submission */
                $submission = $answer->file_path
                    ? $codeSubmissions->get($answer->file_path)
                    : $attempt->codeSubmissions->firstWhere('assessment_question_id', $question->getKey());

                if (! $submission || $submission->passed === null) {
                    continue;
                }

                $isCorrect = (bool) $submission->passed;
                $answer->update([
                    'is_correct' => $isCorrect,
                    'points_awarded' => $isCorrect ? $question->points : 0,
                ]);
            }
        }

        if ($attempt->status === 'started') {
            $attempt->update([
                'status' => 'completed',
                'completed_at' => $attempt->completed_at ?? now(),
            ]);
        }

        $attempt->recalculateScore();

        return $attempt->fresh(['assessment.formation', 'user.media', 'answers.question.options']);
    }
}
