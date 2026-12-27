<?php

namespace App\Notifications;

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class InPersonSessionReminder extends Notification implements ShouldQueue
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
        $message = (new MailMessage)
            ->subject('Rappel : votre formation en présentiel a lieu demain')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre session « '.$formation->title.' » commence demain, le '.$formation->start_date?->translatedFormat('j F Y').'.');

        if (filled($formation->location)) {
            $message->line('Lieu : '.$formation->location.'.');
        }

        return $message->action('Voir les informations de la session', route('formations.show', ['formation' => $formation->slug]));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;
        $formationTitle = $formation instanceof Formation ? $formation->title : 'votre formation';
        $formationUrl = $formation instanceof Formation
            ? route('formations.show', ['formation' => $formation->slug])
            : route('formations.suivi');
        $date = $formation instanceof Formation && $formation->start_date !== null
            ? $formation->start_date->translatedFormat('j F')
            : 'demain';
        $location = $formation instanceof Formation && filled($formation->location)
            ? 'Lieu : '.$formation->location.'.'
            : 'Consultez les détails sur GauDev.';

        return new WebPushMessage(
            title: 'Session demain : '.$formationTitle,
            body: 'Début demain ('.$date.'). '.$location,
            tag: 'session-'.($formation instanceof Formation ? $formation->getKey() : $this->registration->formation_id),
            url: $formationUrl,
            actions: [
                ['action' => 'open', 'title' => 'Détails'],
                ['action' => 'later', 'title' => 'Plus tard'],
            ],
            type: 'in_person_session_reminder',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;

        return [
            'type' => 'in_person_session_reminder',
            'title' => 'Votre formation en présentiel a lieu demain',
            'message' => 'La session « '.$formation->title.' » commence demain, le '.$formation->start_date?->translatedFormat('j F').'.',
            'registration_id' => $this->registration->getKey(),
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'start_date' => $formation->start_date?->toDateString(),
            'location' => $formation->location,
            'url' => route('formations.show', ['formation' => $formation->slug]),
        ];
    }
}
