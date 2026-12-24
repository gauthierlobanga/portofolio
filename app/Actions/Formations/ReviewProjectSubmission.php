<?php

namespace App\Actions\Formations;

use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Notifications\ProjectSubmissionReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewProjectSubmission
{
    public function __invoke(
        UserProjectSubmission $submission,
        User $reviewer,
        string $status,
        ?string $grade,
        string $feedback,
    ): UserProjectSubmission {
        if (! in_array($status, [UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Cette décision de correction n’est pas valide.',
            ]);
        }

        return DB::transaction(function () use ($submission, $reviewer, $status, $grade, $feedback): UserProjectSubmission {
            $lockedSubmission = UserProjectSubmission::query()
                ->with(['project.module.formation.user'])
                ->lockForUpdate()
                ->findOrFail($submission->getKey());

            if ($lockedSubmission->status !== UserProjectSubmission::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'feedback' => 'Cette remise a déjà été corrigée par un autre formateur.',
                ]);
            }

            $lockedSubmission->status = $status;
            $lockedSubmission->grade = $status === UserProjectSubmission::STATUS_GRADED ? $grade : null;
            $lockedSubmission->feedback = trim($feedback);
            $lockedSubmission->graded_at = now();
            $lockedSubmission->save();

            $lockedSubmission->reviews()->create([
                'reviewer_id' => $reviewer->getKey(),
                'status' => $status,
                'grade' => $status === UserProjectSubmission::STATUS_GRADED ? $grade : null,
                'feedback' => trim($feedback),
                'published_at' => now(),
            ]);

            $reviewer->notifications()
                ->where('type', ProjectSubmissionReceived::class)
                ->where('data->submission_id', $lockedSubmission->getKey())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return $lockedSubmission;
        }, attempts: 3);
    }
}
