<?php

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Services\LearningActivityNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('app:send-available-learning-activity-notifications')]
#[Description('Notifie les apprenants quand une évaluation planifiée s’ouvre')]
final class SendAvailableLearningActivityNotifications extends Command
{
    public function handle(LearningActivityNotificationService $notificationService): int
    {
        Assessment::query()
            ->where('is_active', true)
            ->whereNotNull('opens_at')
            ->where('opens_at', '<=', now())
            ->whereNull('availability_notified_at')
            ->where(function (Builder $window): void {
                $window->whereNull('closes_at')
                    ->orWhere('closes_at', '>', now());
            })
            ->where(function (Builder $schedule): void {
                $schedule->whereNotNull('closes_at')
                    ->orWhere(function (Builder $onlineWithoutClosingDate): void {
                        $onlineWithoutClosingDate
                            ->whereDoesntHave('formation', fn (Builder $formation): Builder => $formation
                                ->where('delivery_mode', 'in_person'))
                            ->whereDoesntHave('module.formation', fn (Builder $formation): Builder => $formation
                                ->where('delivery_mode', 'in_person'));
                    });
            })
            ->where(function (Builder $formationScope): void {
                $formationScope
                    ->whereHas('formation', fn (Builder $formations): Builder => $formations
                        ->where('is_active', true)
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now()))
                    ->orWhereHas('module.formation', fn (Builder $formations): Builder => $formations
                        ->where('is_active', true)
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now()));
            })
            ->lazyById(50)
            ->each(fn (Assessment $assessment) => $notificationService->notifyAssessmentIfAvailable($assessment));

        return self::SUCCESS;
    }
}
