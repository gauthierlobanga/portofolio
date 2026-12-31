<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class WelcomeToPlatform extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct()
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'announcements', [
            'database',
            'broadcast',
            PusherBeamsChannel::class,
        ]);
    }

    public function toWebPush(User $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Bienvenue sur GauDev',
            body: 'Votre espace est prêt. Découvrez les formations et les ressources de la plateforme.',
            tag: 'welcome-user-'.$notifiable->getAuthIdentifier(),
            url: route('dashboard'),
            actions: [
                ['action' => 'open', 'title' => 'Découvrir mon espace'],
            ],
            type: 'welcome_to_platform',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'welcome_to_platform',
            'title' => 'Bienvenue sur GauDev',
            'message' => 'Votre espace est prêt. Découvrez les formations et les ressources de la plateforme.',
            'url' => route('dashboard'),
        ];
    }
}
