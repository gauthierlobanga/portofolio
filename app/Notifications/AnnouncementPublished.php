<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class AnnouncementPublished extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public Announcement $announcement) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $role = $notifiable instanceof User && $notifiable->canAccessTrainerDashboard() ? 'trainer' : 'learner';
        $category = $role === 'trainer' ? 'alerts' : 'announcements';

        return $this->preferredChannels($notifiable, $role, $category, ['database', 'mail', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->announcement->title)
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($this->announcement->message);

        if ($this->announcement->requires_paid_registration) {
            return $mail->action($this->announcement->action_text ?: 'Réserver ma place', $this->actionUrl());
        }

        if (filled($this->announcement->action_url)) {
            return $mail->action($this->announcement->action_text ?: 'En savoir plus', $this->announcement->action_url);
        }

        return $mail->action('Ouvrir les notifications', route('notifications'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'announcement_published',
            'title' => $this->announcement->title,
            'message' => Str::limit(strip_tags($this->announcement->message), 500),
            'announcement_id' => $this->announcement->getKey(),
            'announcement_type' => $this->announcement->type,
            'url' => $this->announcement->requires_paid_registration ? $this->actionUrl() : route('notifications'),
            'action_url' => $this->announcement->requires_paid_registration
                ? $this->actionUrl()
                : $this->announcement->action_url,
            'action_text' => $this->announcement->action_text,
        ];
    }

    private function actionUrl(): string
    {
        return route('announcements.registration.start', ['announcement' => $this->announcement]);
    }
}
