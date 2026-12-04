<?php

namespace App\Observers;

use App\Actions\Formations\CompleteFormationModule;
use App\Actions\Formations\IssueFormationCertificate;
use App\Actions\Formations\NotifyFormationTeamOfAssessmentSubmission;
use App\Models\FormationRegistration;
use App\Models\UserAssessmentAttempt;
use App\Notifications\AssessmentAttemptReviewed;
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

        if (in_array($attempt->status, ['completed', 'graded'], true)
            && $attempt->wasChanged('status')
            && $attempt->getOriginal('status') === 'started') {
            DB::afterCommit(fn () => app(NotifyFormationTeamOfAssessmentSubmission::class)($attempt));
        }

        if ($attempt->status !== 'graded'
            || ! $attempt->wasChanged(['status', 'score', 'passed', 'feedback'])) {
            return;
        }

        $attempt->loadMissing('user', 'assessment.module.formation', 'assessment.formation');

        if ($attempt->user) {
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
        }

        if ($attempt->assessment->module && $attempt->assessment->type !== 'admission') {
            app(CompleteFormationModule::class)($attempt);
        }

        if (! $attempt->passed || $attempt->assessment->module || $attempt->assessment->type !== 'exam') {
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
