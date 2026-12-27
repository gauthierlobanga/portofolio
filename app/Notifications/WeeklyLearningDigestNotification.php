<?php

namespace App\Notifications;

use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class WeeklyLearningDigestNotification extends Notification
{
    use RespectsNotificationPreferences;

    /**
     * @param  array{completed_modules: int, reward_points: int, streak_days: int, next_title: ?string, next_url: string}  $summary
     */
    public function __construct(public array $summary) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'daily_summary', ['database', 'mail', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('Votre résumé hebdomadaire d’apprentissage GauDev'))
            ->greeting(__('Bonjour :name !', ['name' => $notifiable->name]))
            ->line(__('Voici votre bilan de la semaine sur GauDev :'))
            ->line(__('• Modules complétés : :count', ['count' => $this->summary['completed_modules']]))
            ->line(__('• Solde GauDev Rewards : :pts pts (série : :streak j)', [
                'pts' => $this->summary['reward_points'],
                'streak' => $this->summary['streak_days'],
            ]));

        if (filled($this->summary['next_title'] ?? null)) {
            $message->line(__('Prochaine étape recommandée : :title', ['title' => $this->summary['next_title']]));
        }

        return $message->action(__('Reprendre mon parcours'), $this->summary['next_url']);
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Votre résumé hebdomadaire',
            body: $this->summary['completed_modules'].' module(s) terminé(s) cette semaine. Ouvrez GauDev pour poursuivre.',
            tag: 'resume-hebdo',
            url: $this->summary['next_url'],
            actions: [
                ['action' => 'open', 'title' => 'Reprendre'],
                ['action' => 'later', 'title' => 'Plus tard'],
            ],
            type: 'weekly_learning_digest',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'weekly_learning_digest',
            'title' => __('Votre résumé hebdomadaire est prêt'),
            'message' => __(':modules module(s) terminé(s) · :pts pts Rewards.', [
                'modules' => $this->summary['completed_modules'],
                'pts' => $this->summary['reward_points'],
            ]),
            'url' => $this->summary['next_url'],
        ];
    }
}
