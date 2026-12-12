<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CampusUpdateNotification extends Notification
{
    /**
     * @param  array{meeting_id?: string, reminder_type?: string, meeting_starts_at?: string}  $context
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $updateType,
        public array $context = [],
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $data = [
            'type' => 'campus_update',
            'update_type' => $this->updateType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];

        if ($this->context !== []) {
            $data['context'] = $this->context;
        }

        return $data;
    }
}
