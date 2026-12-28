<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\PusherBeamsService;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Notifications\Notification;

final class PusherBeamsChannel
{
    public function __construct(private PusherBeamsService $beams) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User
            || ! $this->beams->isConfigured()
            || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $webPush = $notification->toWebPush($notifiable);

        if (! $webPush instanceof WebPushMessage) {
            return;
        }

        $payload = $webPush->toArray();

        $this->beams->publishToUser(
            $notifiable,
            $payload['title'],
            $payload['body'],
            is_string($payload['data']['url'] ?? null) ? $payload['data']['url'] : null,
            [
                'type' => is_string($payload['data']['type'] ?? null) ? $payload['data']['type'] : null,
                'tag' => $payload['tag'],
                'renotify' => $webPush->renotify,
                'actions' => $payload['actions'],
            ],
        );
    }
}
