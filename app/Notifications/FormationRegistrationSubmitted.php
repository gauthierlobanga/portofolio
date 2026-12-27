<?php

namespace App\Notifications;

use App\Models\FormationRegistration;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FormationRegistrationSubmitted extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationRegistration $registration)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'announcements', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hasImmediateAccess = $this->hasImmediateAccess();
        $isWaitlisted = $this->registration->status === FormationRegistration::STATUS_WAITLISTED;

        return (new MailMessage)
            ->subject($hasImmediateAccess ? 'Votre inscription est confirmée' : 'Votre demande d’inscription a bien été reçue')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($hasImmediateAccess
                ? 'Votre inscription gratuite à la formation « '.$this->registration->formation->title.' » est confirmée. Votre accès au parcours est maintenant ouvert.'
                : 'Votre inscription à la formation « '.$this->registration->formation->title.' » a bien été enregistrée.')
            ->line('Statut : '.FormationRegistration::statusOptions()[$this->registration->status])
            ->action(
                $hasImmediateAccess ? 'Commencer la formation' : 'Suivre mon inscription',
                route($hasImmediateAccess ? 'formations.learn' : 'formations.show', ['formation' => $this->registration->formation->slug]),
            )
            ->line($hasImmediateAccess
                ? 'Retrouvez vos modules, vos évaluations et votre progression dans votre espace apprenant.'
                : ($isWaitlisted
                    ? 'Votre place sera confirmée si une place se libère. Nous vous en informerons par e-mail.'
                    : 'Vous recevrez une nouvelle notification dès que votre demande sera traitée.'));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;
        $hasImmediateAccess = $this->hasImmediateAccess();

        if ($hasImmediateAccess) {
            return new WebPushMessage(
                title: 'Inscription acceptée : '.$formation->title,
                body: 'Vous avez accès à la formation. Commencez par le module 1.',
                tag: 'inscription-'.$this->registration->getKey(),
                url: route('formations.learn', ['formation' => $formation->slug]),
                actions: [
                    ['action' => 'open', 'title' => 'Commencer'],
                    ['action' => 'secondary', 'title' => 'Voir le programme', 'url' => route('formations.show', ['formation' => $formation->slug])],
                ],
                type: 'formation_registration_submitted',
            );
        }

        return new WebPushMessage(
            title: 'Demande d’inscription reçue',
            body: 'Formation '.$formation->title.' : votre dossier est en cours d’examen. Vous serez averti de la décision.',
            tag: 'inscription-'.$this->registration->getKey(),
            url: route('formations.show', ['formation' => $formation->slug]),
            actions: [
                ['action' => 'open', 'title' => 'Suivre ma demande'],
            ],
            type: 'formation_registration_submitted',
        );
    }

    public function toArray(object $notifiable): array
    {
        $hasImmediateAccess = $this->hasImmediateAccess();

        return [
            'type' => 'formation_registration_submitted',
            'title' => $hasImmediateAccess ? 'Votre inscription est confirmée' : 'Votre demande d’inscription a bien été reçue',
            'message' => $hasImmediateAccess
                ? 'Votre accès à « '.$this->registration->formation->title.' » est ouvert.'
                : 'Votre demande pour « '.$this->registration->formation->title.' » a bien été enregistrée.',
            'registration_id' => $this->registration->getKey(),
            'formation_id' => $this->registration->formation_id,
            'formation_title' => $this->registration->formation->title,
            'status' => $this->registration->status,
            'url' => route($hasImmediateAccess ? 'formations.learn' : 'formations.show', ['formation' => $this->registration->formation->slug]),
        ];
    }

    private function hasImmediateAccess(): bool
    {
        return $this->registration->hasActiveAccess();
    }
}
