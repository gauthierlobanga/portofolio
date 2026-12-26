<?php

namespace App\Notifications;

use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class LearningActivityAvailable extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(
        public string $activityType,
        public string $activityId,
        public string $activityTitle,
        public string $formationId,
        public string $formationTitle,
        public string $title,
        public string $message,
        public string $url,
        public string $preferenceCategory,
        public ?string $availableAt = null,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', $this->preferenceCategory, ['database', 'broadcast', PusherBeamsChannel::class]);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'learning_activity_available',
            'activity_type' => $this->activityType,
            'activity_id' => $this->activityId,
            'activity_title' => $this->activityTitle,
            'formation_id' => $this->formationId,
            'formation_title' => $this->formationTitle,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'available_at' => $this->availableAt,
        ];
    }
}
