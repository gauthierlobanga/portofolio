<?php

namespace App\Console\Commands;

use App\Actions\Recommendations\BuildLearningRecommendations;
use App\Models\User;
use App\Notifications\WeeklyLearningDigestNotification;
use App\ValueObjects\UserPreferences;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

final class SendWeeklyLearningDigest extends Command
{
    protected $signature = 'app:send-weekly-learning-digest';

    protected $description = 'Envoie le résumé hebdomadaire configurable aux apprenants actifs';

    public function handle(BuildLearningRecommendations $recommendations): int
    {
        $sent = 0;

        User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where(function (Builder $access): void {
                $access->whereHas('formationRegistrations', fn (Builder $registrations): Builder => $registrations->withActiveAccess())
                    ->orWhereHas('subscriptions', fn (Builder $subs): Builder => $subs->currentlyActive());
            })
            ->lazyById(100)
            ->each(function (User $user) use ($recommendations, &$sent): void {
                $frequency = $user->getPreference(UserPreferences::KEY_EMAIL_FREQUENCY, 'daily');
                $notificationsEnabled = (bool) $user->getPreference(UserPreferences::KEY_NOTIFICATIONS, true);

                if (! $notificationsEnabled || $frequency === 'never') {
                    return;
                }

                $recs = $recommendations->execute($user);
                $topRec = $recs['formations'][0] ?? null;

                $user->notify(new WeeklyLearningDigestNotification([
                    'completed_modules' => $user->moduleProgress()->where('status', 'completed')->count(),
                    'reward_points' => (int) ($user->getAttributes()['reward_points_balance'] ?? 0),
                    'streak_days' => (int) ($user->getAttributes()['learning_streak_days'] ?? 0),
                    'next_title' => $topRec['title'] ?? null,
                    'next_url' => $topRec['url'] ?? route('dashboard'),
                ]));

                $sent++;
            });

        $this->info("{$sent} résumé(s) hebdomadaire(s) envoyé(s).");

        return self::SUCCESS;
    }
}
