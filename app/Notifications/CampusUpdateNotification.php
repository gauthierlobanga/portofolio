<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CampusUpdateNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $updateType,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'campus_update',
            'update_type' => $this->updateType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
