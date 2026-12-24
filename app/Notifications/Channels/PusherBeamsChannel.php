<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\PusherBeamsService;
use Illuminate\Notifications\Notification;

final class PusherBeamsChannel
{
    public function __construct(private PusherBeamsService $beams) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $this->beams->isConfigured() || ! method_exists($notification, 'toArray')) {
            return;
        }

        $data = $notification->toArray($notifiable);

        if (! is_array($data)) {
            return;
        }

        $title = is_string($data['title'] ?? null) && trim($data['title']) !== ''
            ? $data['title']
            : 'Un rappel vous attend';
        $body = is_string($data['message'] ?? null) && trim($data['message']) !== ''
            ? $data['message']
            : 'Ouvrez GauDev pour consulter les détails de votre parcours.';
        $url = is_string($data['url'] ?? null) ? $data['url'] : null;

        $this->beams->publishToUser($notifiable, $title, $body, $url, [
            'type' => is_string($data['type'] ?? null) ? $data['type'] : null,
        ]);
    }
}
