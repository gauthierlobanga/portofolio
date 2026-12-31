<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Services\AnnouncementEventAccessLink;
use App\Support\Notifications\WebPushMessage;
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
        $channels = ['database', 'mail', 'broadcast'];

        if ($this->announcement->type === 'feature'
            && $this->announcement->event_type === null
            && ! $this->announcement->isPaidEvent()) {
            $channels[] = PusherBeamsChannel::class;
        }

        return $this->preferredChannels($notifiable, $role, $category, $channels);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->announcement->title)
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($this->announcement->message);

        if ($this->announcement->isPaidEvent()) {
            return $mail->action($this->announcement->action_text ?: 'Réserver ma place', $this->actionUrl());
        }

        if ($this->announcement->event_type !== null) {
            $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($this->announcement);

            if ($eventAccessUrl !== null) {
                return $mail->action($this->announcement->action_text ?: 'Accéder à l’événement', $eventAccessUrl);
            }

            return $mail->action('Ouvrir les notifications', route('notifications'));
        }

        if (filled($this->announcement->action_url)) {
            return $mail->action($this->announcement->action_text ?: 'En savoir plus', $this->announcement->action_url);
        }

        return $mail->action('Ouvrir les notifications', route('notifications'));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $requiresEventAccess = $this->announcement->isPaidEvent() || $this->announcement->event_type !== null;
        $url = $requiresEventAccess
            ? $this->actionUrl()
            : (filled($this->announcement->action_url) ? $this->announcement->action_url : route('notifications'));

        return new WebPushMessage(
            title: $this->announcement->title,
            body: Str::limit(strip_tags($this->announcement->message), 240, ''),
            tag: 'annonce-'.$this->announcement->getKey(),
            url: $url,
            actions: [
                [
                    'action' => 'open',
                    'title' => $this->announcement->action_text ?: 'En savoir plus',
                    'url' => $url,
                ],
            ],
            type: 'announcement_published',
        );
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
            'url' => $this->announcement->isPaidEvent() || $this->announcement->event_type !== null
                ? $this->actionUrl()
                : route('notifications'),
            'action_url' => $this->announcement->isPaidEvent() || $this->announcement->event_type !== null
                ? $this->actionUrl()
                : $this->announcement->action_url,
            'action_text' => $this->announcement->action_text,
        ];
    }

    private function actionUrl(): string
    {
        if ($this->announcement->isPaidEvent()) {
            return route('announcements.registration.start', ['announcement' => $this->announcement]);
        }

        return app(AnnouncementEventAccessLink::class)->make($this->announcement)
            ?? route('notifications');
    }
}
