<?php

namespace App\Notifications;

use App\Models\CommunityModerationAlert;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CommunityModerationAlertSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public CommunityModerationAlert $alert)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', PusherBeamsChannel::class];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync', PusherBeamsChannel::class => 'deferred'];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Alerte de modération',
            body: 'Une publication de la communauté nécessite votre vérification.',
            tag: 'moderation-'.$this->alert->getKey(),
            url: route('dashboard.community.manage'),
            actions: [
                ['action' => 'open', 'title' => 'Vérifier'],
            ],
            type: 'community_moderation_alert',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->alert->loadMissing(['rule', 'author', 'content']);

        return [
            'type' => 'community_moderation_alert',
            'title' => __('Une publication nécessite une vérification'),
            'message' => __('Une règle de la communauté a signalé un contenu pour examen.'),
            'alert_id' => (string) $this->alert->getKey(),
            'rule' => $this->alert->rule?->name,
            'url' => route('dashboard.community.manage'),
        ];
    }
}
