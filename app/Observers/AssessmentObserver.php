<?php

namespace App\Observers;

use App\Models\Assessment;
use App\Services\LearningActivityNotificationService;

final class AssessmentObserver
{
    public function created(Assessment $assessment): void
    {
        app(LearningActivityNotificationService::class)->notifyAssessmentIfAvailable($assessment);
    }

    public function updated(Assessment $assessment): void
    {
        if ($assessment->wasChanged('is_active')
            || $assessment->wasChanged('opens_at')
            || $assessment->wasChanged('closes_at')) {
            $assessment->forceFill(['availability_notified_at' => null])->saveQuietly();
            app(LearningActivityNotificationService::class)->notifyAssessmentIfAvailable($assessment);
        }
    }
}
