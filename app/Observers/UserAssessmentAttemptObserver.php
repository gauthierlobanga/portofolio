<?php

namespace App\Observers;

use App\Actions\Assessments\BuildAssessmentFeedback;
use App\Actions\Formations\CompleteFormationModule;
use App\Actions\Formations\IssueFormationCertificate;
use App\Actions\Formations\NotifyFormationTeamOfAssessmentSubmission;
use App\Actions\Formations\NotifyLearnerOfModuleProjectSubmission;
use App\Models\FormationRegistration;
use App\Models\RewardTransaction;
use App\Models\UserAssessmentAttempt;
use App\Notifications\AssessmentAttemptReviewed;
use App\Services\RewardService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserAssessmentAttemptObserver
{
    public function created(UserAssessmentAttempt $attempt): void
    {
        $this->invalidateLearnerAnalytics($attempt);
    }

    public function updated(UserAssessmentAttempt $attempt): void
    {
        $this->invalidateLearnerAnalytics($attempt);

        $resultWasUpdated = $attempt->status === 'graded'
            && $attempt->wasChanged(['status', 'score', 'passed', 'feedback']);

        if (in_array($attempt->status, ['completed', 'graded'], true)
            && $attempt->wasChanged('status')
            && $attempt->getOriginal('status') === 'started') {
            DB::afterCommit(fn () => app(NotifyFormationTeamOfAssessmentSubmission::class)($attempt));
            DB::afterCommit(fn () => app(NotifyLearnerOfModuleProjectSubmission::class)($attempt));
        }

        if ($attempt->status !== 'graded') {
            return;
        }

        $attempt->loadMissing('user', 'assessment.module.formation', 'assessment.formation');

        if ($attempt->competition_announcement_id === null
            && $attempt->assessment->type !== 'admission'
            && ($attempt->assessment->formation_module_id !== null || $attempt->assessment->type === 'exam')
            && blank($attempt->automated_feedback)) {
            $attempt->forceFill([
                'automated_feedback' => app(BuildAssessmentFeedback::class)->execute($attempt),
            ])->saveQuietly();
        }

        if (! $resultWasUpdated) {
            return;
        }

        DB::afterCommit(function () use ($attempt): void {
            try {
                $attempt->user->notify(new AssessmentAttemptReviewed($attempt));
            } catch (Throwable $exception) {
                Log::warning('Le retour a été enregistré, mais sa notification e-mail n’a pas pu être envoyée.', [
                    'attempt_id' => $attempt->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        });

        if ($attempt->status === 'graded' && $attempt->passed) {
            $points = $attempt->assessment->type === 'exam'
                ? RewardService::POINTS_FINAL_EXAM_PASSED
                : RewardService::POINTS_ASSESSMENT_PASSED;

            app(RewardService::class)->awardPoints(
                user: $attempt->user,
                points: $points,
                actionType: RewardTransaction::ACTION_ASSESSMENT_PASSED,
                description: __('Évaluation réussie : :title', ['title' => $attempt->assessment->title]),
                source: $attempt->assessment,
                idempotencyKey: 'assessment_passed:'.$attempt->user_id.':'.$attempt->assessment_id,
                recordDailyStreak: true,
            );
        }

        if ($attempt->assessment->formation_module_id !== null && $attempt->assessment->type !== 'admission') {
            app(CompleteFormationModule::class)($attempt);
        }

        if (! $attempt->passed || $attempt->assessment->formation_module_id !== null || $attempt->assessment->type !== 'exam') {
            return;
        }

        $registration = FormationRegistration::query()
            ->where('user_id', $attempt->user_id)
            ->where('formation_id', $attempt->assessment->formation_id)
            ->withActiveAccess()
            ->first();

        if ($registration) {
            app(IssueFormationCertificate::class)($registration);
        }
    }

    public function deleted(UserAssessmentAttempt $attempt): void
    {
        $this->invalidateLearnerAnalytics($attempt);
    }

    private function invalidateLearnerAnalytics(UserAssessmentAttempt $attempt): void
    {
        $userIds = collect([$attempt->getOriginal('user_id'), $attempt->user_id])
            ->filter(fn (mixed $userId): bool => $userId !== null && $userId !== '')
            ->unique()
            ->values()
            ->all();

        if ($userIds === []) {
            return;
        }

        DB::afterCommit(function () use ($userIds): void {
            foreach ($userIds as $userId) {
                Cache::forget(UserAssessmentAttempt::LEARNER_ANALYTICS_CACHE_PREFIX.$userId);
            }
        });
    }
}
