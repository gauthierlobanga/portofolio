<?php

namespace App\Notifications;

use App\Models\CommunityModerationAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CommunityModerationAlertSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public CommunityModerationAlert $alert) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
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
