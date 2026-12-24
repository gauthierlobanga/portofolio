<?php

namespace App\Observers;

use App\Models\FormationModule;
use App\Services\LearningActivityNotificationService;

final class FormationModuleObserver
{
    public function created(FormationModule $formationModule): void
    {
        app(LearningActivityNotificationService::class)->notifyNewModule($formationModule);
    }

    public function updated(FormationModule $formationModule): void
    {
        if ($formationModule->wasChanged('is_active') && $formationModule->is_active) {
            app(LearningActivityNotificationService::class)->notifyNewModule($formationModule);
        }
    }
}
