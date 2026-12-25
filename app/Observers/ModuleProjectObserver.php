<?php

namespace App\Observers;

use App\Models\ModuleProject;
use App\Services\LearningActivityNotificationService;

class ModuleProjectObserver
{
    /**
     * Handle the ModuleProject "created" event.
     */
    public function created(ModuleProject $moduleProject): void
    {
        if ($moduleProject->hasPublicCorrection()) {
            app(LearningActivityNotificationService::class)->notifyPublicProjectCorrection($moduleProject);
        }
    }

    /**
     * Handle the ModuleProject "updated" event.
     */
    public function updated(ModuleProject $moduleProject): void
    {
        if ($moduleProject->wasChanged(['correction_content', 'correction_is_public'])
            && $moduleProject->hasPublicCorrection()) {
            app(LearningActivityNotificationService::class)->notifyPublicProjectCorrection($moduleProject);
        }
    }

    /**
     * Handle the ModuleProject "deleted" event.
     */
    public function deleted(ModuleProject $moduleProject): void
    {
        //
    }

    /**
     * Handle the ModuleProject "restored" event.
     */
    public function restored(ModuleProject $moduleProject): void
    {
        //
    }

    /**
     * Handle the ModuleProject "force deleted" event.
     */
    public function forceDeleted(ModuleProject $moduleProject): void
    {
        //
    }
}
