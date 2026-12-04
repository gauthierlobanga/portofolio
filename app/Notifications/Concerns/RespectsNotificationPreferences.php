<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;

trait RespectsNotificationPreferences
{
    /** @param array<int, string> $channels
     * @return array<int, string>
     */
    protected function preferredChannels(object $notifiable, string $role, string $category, array $channels): array
    {
        if (! $notifiable instanceof User || $notifiable instanceof AnonymousNotifiable) {
            return $channels;
        }

        $preferences = (array) $notifiable->getPreference('notification_channels', []);

        return array_values(array_filter($channels, function (string $channel) use ($preferences, $role, $category): bool {
            return match ($channel) {
                'database', 'broadcast' => (bool) data_get($preferences, $role.'.'.$category.'.app', $category !== 'daily_summary'),
                'mail' => (bool) data_get($preferences, $role.'.'.$category.'.email', true),
                default => true,
            };
        }));
    }
}
