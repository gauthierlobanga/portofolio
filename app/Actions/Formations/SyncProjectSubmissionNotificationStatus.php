<?php

namespace App\Actions\Formations;

use App\Models\UserProjectSubmission;
use App\Notifications\ProjectSubmissionReceived;
use Illuminate\Notifications\DatabaseNotification;

class SyncProjectSubmissionNotificationStatus
{
    public function __invoke(UserProjectSubmission $submission): void
    {
        if (! in_array($submission->status, [
            UserProjectSubmission::STATUS_GRADED,
            UserProjectSubmission::STATUS_REJECTED,
        ], true)) {
            return;
        }

        $submission->loadMissing(['project']);

        $notifications = DatabaseNotification::query()
            ->where('type', ProjectSubmissionReceived::class)
            ->where('data->submission_id', $submission->getKey())
            ->get();

        foreach ($notifications as $notification) {
            $data = $notification->data ?? [];
            $data['workflow_status'] = $submission->status;
            $data['workflow_updated_at'] = now()->toIso8601String();
            $data['grade'] = $submission->grade;
            $data['points'] = $submission->project?->points;
            $data['title'] = $submission->status === UserProjectSubmission::STATUS_GRADED
                ? 'Correction publiée'
                : 'Nouvelle version demandée';
            $data['message'] = $submission->status === UserProjectSubmission::STATUS_GRADED
                ? 'Correction publiée : '.$submission->grade.' / '.($submission->project?->points ?? 0).' points.'
                : 'Une nouvelle version de ce projet est demandée.';

            $notification->forceFill([
                'data' => $data,
            ])->save();
        }
    }
}
