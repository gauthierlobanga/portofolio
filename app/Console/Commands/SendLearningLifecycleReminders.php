<?php

namespace App\Console\Commands;

use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\InactiveLearnerReminder;
use App\Notifications\InPersonSessionReminder;
use App\Notifications\LearningAccessExpiring;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

final class SendLearningLifecycleReminders extends Command
{
    protected $signature = 'app:send-learning-lifecycle-reminders';

    protected $description = 'Envoie les rappels de session, d’expiration d’accès et de reprise de formation';

    public function handle(): int
    {
        $tomorrow = now()->addDay();

        $this->sendAccessExpiryReminders($tomorrow);
        $this->sendInPersonSessionReminders($tomorrow);
        $this->sendInactiveLearnerReminders(now()->subDays(7));

        return self::SUCCESS;
    }

    private function sendAccessExpiryReminders(CarbonImmutable $tomorrow): void
    {
        FormationRegistration::query()
            ->with(['user', 'formation'])
            ->withActiveAccess()
            ->whereDate('access_expires_at', $tomorrow->toDateString())
            ->whereNull('access_expiry_reminded_at')
            ->lazyById(100)
            ->each(function (FormationRegistration $registration): void {
                if (! $registration->user?->is_active || ! $registration->formation?->is_active) {
                    return;
                }

                $registration->user->notify(new LearningAccessExpiring($registration));
                $registration->forceFill(['access_expiry_reminded_at' => now()])->saveQuietly();
            });
    }

    private function sendInPersonSessionReminders(CarbonImmutable $tomorrow): void
    {
        FormationRegistration::query()
            ->with(['user', 'formation'])
            ->withActiveAccess()
            ->whereNull('in_person_session_reminded_at')
            ->whereHas('formation', fn (Builder $formation): Builder => $formation
                ->where('is_active', true)
                ->whereIn('delivery_mode', ['in_person', 'hybrid'])
                ->whereDate('start_date', $tomorrow->toDateString()))
            ->lazyById(100)
            ->each(function (FormationRegistration $registration): void {
                if (! $registration->user?->is_active || ! $registration->formation?->is_active) {
                    return;
                }

                $registration->user->notify(new InPersonSessionReminder($registration));
                $registration->forceFill(['in_person_session_reminded_at' => now()])->saveQuietly();
            });
    }

    private function sendInactiveLearnerReminders(CarbonImmutable $inactiveSince): void
    {
        User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereNull('inactive_learning_reminded_at')
            ->where(function (Builder $activity) use ($inactiveSince): void {
                $activity
                    ->where(fn (Builder $neverLoggedIn): Builder => $neverLoggedIn
                        ->whereNull('last_login_at')
                        ->where('created_at', '<=', $inactiveSince))
                    ->orWhere('last_login_at', '<=', $inactiveSince);
            })
            ->whereDoesntHave('moduleProgress', fn (Builder $progress): Builder => $progress
                ->where('last_accessed_at', '>', $inactiveSince))
            ->whereHas('formationRegistrations', fn (Builder $registrations): Builder => $registrations
                ->withActiveAccess())
            ->lazyById(100)
            ->each(function (User $user): void {
                $user->notify(new InactiveLearnerReminder);
                $user->forceFill(['inactive_learning_reminded_at' => now()])->saveQuietly();
            });
    }
}
