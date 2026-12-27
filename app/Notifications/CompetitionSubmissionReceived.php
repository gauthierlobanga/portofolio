<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CompetitionSubmissionReceived extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(
        public Announcement $announcement,
        public AnnouncementRegistration $registration,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'submissions', ['database', 'broadcast', 'mail', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $recipientName = $notifiable instanceof User ? $notifiable->name : __('formateur');

        return (new MailMessage)
            ->subject(__('Nouvelle copie de concours à corriger'))
            ->greeting(__('Bonjour :name !', ['name' => $recipientName]))
            ->line(__('Une nouvelle copie a été déposée pour « :title » et attend votre correction.', ['title' => $this->announcement->title]))
            ->action(__('Ouvrir les corrections'), route('trainer.competitions.corrections', $this->announcement));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Copie à corriger : '.$this->announcement->title,
            body: 'Une nouvelle copie de concours attend votre correction.',
            tag: 'concours-copie-'.$this->registration->getKey(),
            url: route('trainer.competitions.corrections', $this->announcement),
            actions: [
                ['action' => 'open', 'title' => 'Corriger'],
            ],
            type: 'competition_submission_received',
        );
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'competition_submission_received',
            'title' => __('Copie de concours à corriger'),
            'message' => __('Une nouvelle copie attend votre correction pour « :title ».', ['title' => $this->announcement->title]),
            'announcement_id' => (string) $this->announcement->getKey(),
            'registration_id' => (string) $this->registration->getKey(),
            'url' => route('trainer.competitions.corrections', $this->announcement),
        ];
    }
}
