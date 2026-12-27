<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\PusherBeamsService;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class PusherBeamsChannel
{
    public function __construct(private PusherBeamsService $beams) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $this->beams->isConfigured()) {
            return;
        }

        if (method_exists($notification, 'toWebPush')) {
            $webPush = $notification->toWebPush($notifiable);

            if ($webPush instanceof WebPushMessage) {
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

                return;
            }
        }

        if (! method_exists($notification, 'toArray')) {
            return;
        }

        $data = $notification->toArray($notifiable);

        if (! is_array($data)) {
            return;
        }

        $title = is_string($data['title'] ?? null) && trim($data['title']) !== ''
            ? $data['title']
            : 'Rappel GauDev';
        $body = is_string($data['message'] ?? null) && trim($data['message']) !== ''
            ? $data['message']
            : 'Ouvrez GauDev pour voir le détail.';
        $url = is_string($data['url'] ?? null) ? $data['url'] : null;
        $type = is_string($data['type'] ?? null) ? $data['type'] : null;

        $this->beams->publishToUser($notifiable, $title, $body, $url, [
            'type' => $type,
            'tag' => $type ? Str::slug($type) : 'gaudev-notification',
        ]);
    }
}
