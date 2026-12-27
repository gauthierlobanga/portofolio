<?php

namespace App\Notifications;

use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class TrainerDailySummary extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    /**
     * @param  array<int, array{title: string, message: string}>  $items
     */
    public function __construct(public array $items) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'daily_summary', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Votre résumé quotidien de formation')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Voici les notifications non lues des dernières 24 heures.');

        foreach (array_slice($this->items, 0, 20) as $item) {
            $message->line('• '.$item['title'].': '.$item['message']);
        }

        return $message
            ->action('Ouvrir les notifications', route('notifications'))
            ->line('Vous recevez ce résumé selon vos préférences de notification.');
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Résumé formateur du jour',
            body: count($this->items).' notification(s) non lue(s) des dernières 24 heures.',
            tag: 'resume-formateur',
            url: route('notifications'),
            actions: [
                ['action' => 'open', 'title' => 'Consulter'],
            ],
            type: 'trainer_daily_summary',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'trainer_daily_summary',
            'title' => 'Votre résumé quotidien est prêt',
            'message' => count($this->items).' notification(s) non lue(s) des dernières 24 heures.',
            'item_count' => count($this->items),
            'url' => route('notifications'),
        ];
    }
}
