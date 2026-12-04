<?php

namespace App\Notifications;

use App\Models\FormationRegistration;
use App\Notifications\Concerns\RespectsNotificationPreferences;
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
        return $this->preferredChannels($notifiable, 'learner', 'announcements', ['mail', 'database', 'broadcast']);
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
