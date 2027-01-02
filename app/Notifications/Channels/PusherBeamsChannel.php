<?php

namespace App\Notifications\Channels;

use App\Jobs\RetryWebPushNotification;
use App\Models\User;
use App\Services\PusherBeamsService;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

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

        $url = is_string($payload['data']['url'] ?? null) ? $payload['data']['url'] : null;
        $metadata = [
            'notification_id' => $notification->id,
            'type' => is_string($payload['data']['type'] ?? null) ? $payload['data']['type'] : null,
            'tag' => $payload['tag'],
            'renotify' => $webPush->renotify,
            'actions' => $payload['actions'],
        ];

        try {
            $this->beams->publishToUser($notifiable, $payload['title'], $payload['body'], $url, $metadata);
        } catch (Throwable $exception) {
            Log::warning('La publication push a échoué. Une nouvelle tentative sera planifiée.', [
                'notification_id' => $notification->id,
                'exception' => $exception::class,
            ]);

            try {
                RetryWebPushNotification::dispatch((string) $notifiable->getKey(), $payload['title'], $payload['body'], $url, $metadata)
                    ->onConnection(config('queue.default') === 'sync' ? 'database' : config('queue.default'))
                    ->delay(now()->addMinute());
            } catch (Throwable $queueException) {
                Log::error('La nouvelle tentative push n’a pas pu être planifiée.', [
                    'notification_id' => $notification->id,
                    'exception' => $queueException::class,
                ]);
            }
        }
    }
}
