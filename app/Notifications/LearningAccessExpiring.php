<?php

namespace App\Notifications;

use App\Models\FormationRegistration;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LearningAccessExpiring extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationRegistration $registration)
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
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;

        return (new MailMessage)
            ->subject('Votre accès à la formation arrive à échéance')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre accès à la formation « '.$formation->title.' » arrive à échéance le '.$this->registration->access_expires_at?->translatedFormat('j F Y à H:i').'.')
            ->line('Vous pouvez terminer les leçons et déposer vos travaux avant cette date.')
            ->action('Continuer la formation', route('formations.show', ['formation' => $formation->slug]));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;

        return [
            'type' => 'learning_access_expiring',
            'title' => 'Votre accès expire bientôt',
            'message' => 'Votre accès à « '.$formation->title.' » expire le '.$this->registration->access_expires_at?->translatedFormat('j M à H:i').'.',
            'registration_id' => $this->registration->getKey(),
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'access_expires_at' => $this->registration->access_expires_at?->toIso8601String(),
            'url' => route('formations.show', ['formation' => $formation->slug]),
        ];
    }
}
