<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\TrainerDailySummary;
use Illuminate\Console\Command;

final class SendTrainerDailySummary extends Command
{
    protected $signature = 'app:send-trainer-daily-summary';

    protected $description = 'Envoie aux formateurs un résumé de leurs notifications non lues';

    public function handle(): int
    {
        $trainers = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['trainer', 'formateur', 'super_admin', 'admin', 'Manager']))
            ->get();

        foreach ($trainers as $trainer) {
            $preferences = (array) $trainer->getPreference('notification_channels', []);
            $emailEnabled = (bool) data_get($preferences, 'trainer.daily_summary.email', true);
            $appEnabled = (bool) data_get($preferences, 'trainer.daily_summary.app', false);

            if (! $emailEnabled && ! $appEnabled) {
                continue;
            }

            $items = $trainer->unreadNotifications()
                ->where('created_at', '>=', now()->subDay())
                ->where('type', '!=', TrainerDailySummary::class)
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn ($notification): array => [
                    'title' => (string) data_get($notification->data, 'title', ''),
                    'message' => (string) data_get($notification->data, 'message', ''),
                ])
                ->filter(fn (array $item): bool => filled($item['title']) && filled($item['message']))
                ->values()
                ->all();

            if ($items !== []) {
                $trainer->notify(new TrainerDailySummary($items));
            }
        }

        return self::SUCCESS;
    }
}
