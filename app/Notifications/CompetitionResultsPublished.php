<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CompetitionResultsPublished extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public Announcement $announcement)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'evaluations', ['database', 'broadcast', 'mail', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $recipientName = $notifiable instanceof User ? $notifiable->name : __('participant');

        return (new MailMessage)
            ->subject(__('Les résultats du concours sont publiés'))
            ->greeting(__('Bonjour :name !', ['name' => $recipientName]))
            ->line(__('Les résultats de « :title » sont maintenant disponibles dans votre espace.', ['title' => $this->announcement->title]))
            ->action(__('Consulter mes résultats'), route('concours.results', $this->announcement));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Résultats publiés : '.$this->announcement->title,
            body: 'Les résultats du concours sont disponibles. Ouvrez GauDev pour consulter votre classement.',
            tag: 'concours-'.$this->announcement->getKey(),
            url: route('concours.results', $this->announcement),
            actions: [
                ['action' => 'open', 'title' => 'Voir les résultats'],
            ],
            type: 'competition_results_published',
        );
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'competition_results_published',
            'announcement_id' => (string) $this->announcement->getKey(),
            'title' => __('Résultats publiés'),
            'message' => __('Les résultats de « :title » sont disponibles.', ['title' => $this->announcement->title]),
            'url' => route('concours.results', $this->announcement),
        ];
    }
}
