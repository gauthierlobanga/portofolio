<?php

namespace App\Notifications;

use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class InactiveLearnerReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct()
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'announcements', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reprenez votre parcours de formation')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre espace de formation vous attend. Reprenez là où vous vous étiez arrêté et avancez à votre rythme.')
            ->action('Reprendre ma formation', route('formations.index'));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Reprenez votre parcours GauDev',
            body: 'Vos cours vous attendent. Reprenez là où vous vous êtes arrêté.',
            tag: 'reprise-parcours',
            url: route('formations.index'),
            actions: [
                ['action' => 'open', 'title' => 'Reprendre'],
                ['action' => 'later', 'title' => 'Plus tard'],
            ],
            type: 'inactive_learner_reminder',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'inactive_learner_reminder',
            'title' => 'Prêt à reprendre votre formation ?',
            'message' => 'Retrouvez vos cours et continuez votre parcours à votre rythme.',
            'url' => route('formations.index'),
        ];
    }
}
