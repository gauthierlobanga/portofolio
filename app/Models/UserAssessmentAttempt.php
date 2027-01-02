<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property-read User $user
 * @property-read Assessment $assessment
 * @property array<int, string>|null $question_order
 */
class UserAssessmentAttempt extends Model
{
    use HasFactory, HasUuids;

    public const LEARNER_ANALYTICS_CACHE_PREFIX = 'learner_analytics:user:';

    protected $fillable = [
        'user_id',
        'assessment_id',
        'status',
        'started_at',
        'last_activity_at',
        'completed_at',
        'score',
        'passed',
        'feedback',
        'question_order',
        'competition_announcement_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'completed_at' => 'datetime',
            'score' => 'decimal:2',
            'passed' => 'boolean',
            'question_order' => 'array',
            'automated_feedback' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function competitionAnnouncement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'competition_announcement_id');
    }

    /** @return HasMany<UserAssessmentAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(UserAssessmentAnswer::class, 'user_assessment_attempt_id');
    }

    public function codeSubmissions(): HasMany
    {
        return $this->hasMany(CodeSubmission::class, 'user_assessment_attempt_id');
    }

    /** @return Collection<int, AssessmentQuestion> */
    public function assessmentQuestions(): Collection
    {
        $this->loadMissing('assessment.questions');
        $questions = $this->assessment->questions;

        return is_array($this->question_order)
            ? $questions->whereIn('id', $this->question_order)->values()
            : $questions;
    }

    public function recalculateScore(): void
    {
        $dirtyAttributes = $this->getDirty();
        $this->refresh();

        if ($dirtyAttributes !== []) {
            $this->forceFill($dirtyAttributes);
        }

        if (! in_array($this->status, ['completed', 'graded'], true)) {
            return;
        }

        $this->loadMissing(['assessment.questions.options', 'answers.question']);
        $questions = $this->assessment->questions;
        if (is_array($this->question_order)) {
            $questions = $questions->whereIn('id', $this->question_order);
        }

        $this->gradeUnmarkedMultipleChoiceAnswers($questions);

        $totalPossible = $questions->sum('points');
        $awarded = $this->answers->sum(function (UserAssessmentAnswer $answer): float {
            $questionPoints = (float) ($answer->question?->points ?? 0);
            $pointsAwarded = (float) ($answer->points_awarded ?? 0);

            return min($questionPoints, max(0, $pointsAwarded));
        });
        $percentage = $totalPossible > 0 ? round(($awarded / $totalPossible) * 100, 2) : 0.0;
        $hasUngradedAnswers = $this->answers->count() < $questions->count()
            || $this->answers->contains(
                fn (UserAssessmentAnswer $answer): bool => $answer->is_correct === null,
            );
        $isGraded = ! $hasUngradedAnswers;
        $passed = $isGraded
            && $percentage >= $this->assessment->passing_score;

        $this->forceFill([
            'score' => $percentage,
            'passed' => $passed,
            'status' => $isGraded ? 'graded' : 'completed',
            'completed_at' => $this->completed_at ?? now(),
        ])->save();
    }

    /**
     * @param  Collection<int, AssessmentQuestion>  $questions
     */
    private function gradeUnmarkedMultipleChoiceAnswers(Collection $questions): void
    {
        $answersByQuestion = $this->answers->keyBy('assessment_question_id');

        foreach ($questions as $question) {
            if (! in_array($question->type, [AssessmentQuestion::TYPE_MULTIPLE_CHOICE, 'qcm'], true)) {
                continue;
            }

            $answer = $answersByQuestion->get($question->getKey());

            if (! $answer instanceof UserAssessmentAnswer) {
                $answer = $this->answers()->create([
                    'assessment_question_id' => $question->getKey(),
                    'answer_text' => null,
                    'is_correct' => null,
                    'points_awarded' => 0,
                ]);
                $answer->setRelation('question', $question);
                $this->answers->push($answer);
            }

            if ($answer->is_correct !== null) {
                continue;
            }

            $selectedOptionIds = $question->allows_multiple_answers
                ? json_decode((string) $answer->answer_text, true)
                : (filled($answer->answer_text) ? [(string) $answer->answer_text] : []);
            $selectedOptionIds = is_array($selectedOptionIds)
                ? array_values(array_unique(array_map('strval', $selectedOptionIds)))
                : [];
            sort($selectedOptionIds);

            $correctOptionIds = $question->options
                ->where('is_correct', true)
                ->pluck('id')
                ->map(fn (mixed $optionId): string => (string) $optionId)
                ->sort()
                ->values()
                ->all();
            $isCorrect = $correctOptionIds !== [] && $selectedOptionIds === $correctOptionIds;

            $answer->forceFill([
                'is_correct' => $isCorrect,
                'points_awarded' => $isCorrect ? (float) $question->points : 0,
            ])->saveQuietly();
        }
    }
}
