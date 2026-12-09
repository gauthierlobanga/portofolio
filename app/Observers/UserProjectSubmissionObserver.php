<?php

namespace App\Observers;

use App\Actions\Formations\CompleteFormationModule;
use App\Actions\Formations\NotifyFormationTeamOfProjectSubmission;
use App\Actions\Formations\SyncProjectSubmissionNotificationStatus;
use App\Models\RewardTransaction;
use App\Models\UserProjectSubmission;
use App\Notifications\ProjectSubmissionReviewed;
use App\Services\RewardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserProjectSubmissionObserver
{
    public function created(UserProjectSubmission $submission): void
    {
        if ($submission->status === UserProjectSubmission::STATUS_SUBMITTED) {
            DB::afterCommit(fn () => app(NotifyFormationTeamOfProjectSubmission::class)($submission));
        }
    }

    public function saving(UserProjectSubmission $submission): void
    {
        if (! in_array($submission->status, [
            UserProjectSubmission::STATUS_GRADED,
            UserProjectSubmission::STATUS_REJECTED,
        ], true)) {
            return;
        }

        if (! $submission->submitted_at) {
            throw ValidationException::withMessages([
                'status' => 'Seul un projet envoyé peut être évalué.',
            ]);
        }

        if (blank($submission->feedback)) {
            throw ValidationException::withMessages([
                'feedback' => 'Ajoutez un retour pour expliquer la décision au participant.',
            ]);
        }

        if ($submission->status === UserProjectSubmission::STATUS_GRADED) {
            $points = (int) DB::table('module_projects')
                ->where('id', $submission->module_project_id)
                ->value('points');

            if (! is_numeric($submission->grade)
                || (float) $submission->grade < 0
                || (float) $submission->grade > $points) {
                throw ValidationException::withMessages([
                    'grade' => 'La note doit être comprise entre 0 et '.$points.' points.',
                ]);
            }
        } else {
            $submission->grade = null;
        }

        if ($submission->isDirty(['status', 'grade', 'feedback']) || ! $submission->graded_at) {
            $submission->graded_at = now();
        }
    }

    public function updated(UserProjectSubmission $submission): void
    {
        if (! $submission->wasChanged(['status', 'grade', 'feedback'])) {
            return;
        }

        if ($submission->wasChanged('status') && $submission->status === UserProjectSubmission::STATUS_SUBMITTED) {
            DB::afterCommit(fn () => app(NotifyFormationTeamOfProjectSubmission::class)($submission));

            return;
        }

        if (! $submission->wasChanged('status') || ! in_array($submission->status, [
            UserProjectSubmission::STATUS_GRADED,
            UserProjectSubmission::STATUS_REJECTED,
        ], true)) {
            return;
        }

        $submission->loadMissing(['user', 'project.module.formation']);

        DB::afterCommit(fn () => app(SyncProjectSubmissionNotificationStatus::class)($submission));

        if ($submission->user) {
            DB::afterCommit(function () use ($submission): void {
                try {
                    $submission->user->notify(new ProjectSubmissionReviewed($submission));
                } catch (Throwable $exception) {
                    Log::warning('Le retour du projet a été enregistré, mais sa notification e-mail n’a pas pu être envoyée.', [
                        'submission_id' => $submission->getKey(),
                        'exception' => $exception::class,
                    ]);
                }
            });
        }

        if ($submission->status === UserProjectSubmission::STATUS_GRADED) {
            $submission->loadMissing(['user', 'project.module']);

            if ($submission->user && $submission->project) {
                app(RewardService::class)->awardPoints(
                    user: $submission->user,
                    points: RewardService::POINTS_PROJECT_APPROVED,
                    actionType: RewardTransaction::ACTION_PROJECT_APPROVED,
                    description: __('Projet validé : :title', ['title' => $submission->project->title]),
                    source: $submission->project,
                    idempotencyKey: 'project_approved:'.$submission->user_id.':'.$submission->module_project_id,
                    recordDailyStreak: true,
                );
            }

            if ($submission->user && $submission->project?->module) {
                app(CompleteFormationModule::class)->sync($submission->user, $submission->project->module);
            }
        }
    }
}
