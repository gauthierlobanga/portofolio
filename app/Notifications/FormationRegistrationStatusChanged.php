<?php

namespace App\Notifications;

use App\Models\FormationRegistration;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FormationRegistrationStatusChanged extends Notification implements ShouldQueue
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
        $hasImmediateAccess = $this->registration->hasActiveAccess();
        $paymentNeedsApproval = $this->registration->status === FormationRegistration::STATUS_PENDING
            && $this->registration->payment_status === FormationRegistration::PAYMENT_PAID;
        $message = (new MailMessage)
            ->subject($hasImmediateAccess
                ? 'Votre accès à la formation est activé'
                : ($paymentNeedsApproval ? 'Paiement reçu, validation en cours' : 'Mise à jour de votre inscription'))
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($paymentNeedsApproval
                ? 'Votre paiement pour « '.$this->registration->formation->title.' » a été confirmé. L’accès sera ouvert après la validation de votre inscription par l’équipe.'
                : 'Le statut de votre inscription à la formation « '.$this->registration->formation->title.' » a été mis à jour.')
            ->line('Nouveau statut : '.FormationRegistration::statusOptions()[$this->registration->status])
            ->action(
                $hasImmediateAccess ? 'Commencer la formation' : 'Voir la formation',
                route($hasImmediateAccess ? 'formations.learn' : 'formations.show', ['formation' => $this->registration->formation->slug]),
            );

        if ($hasImmediateAccess) {
            $message->line('Vous pouvez maintenant suivre les modules, les projets et votre progression dans votre espace apprenant.');
        }

        return $message;
    }

    public function toArray(object $notifiable): array
    {
        $hasImmediateAccess = $this->registration->hasActiveAccess();
        $paymentNeedsApproval = $this->registration->status === FormationRegistration::STATUS_PENDING
            && $this->registration->payment_status === FormationRegistration::PAYMENT_PAID;

        return [
            'type' => 'formation_registration_status_changed',
            'title' => $hasImmediateAccess
                ? 'Votre accès à la formation est activé'
                : ($paymentNeedsApproval ? 'Paiement reçu, validation en cours' : 'Mise à jour de votre inscription'),
            'message' => $hasImmediateAccess
                ? 'Votre accès à « '.$this->registration->formation->title.' » est maintenant ouvert.'
                : ($paymentNeedsApproval
                    ? 'Votre paiement est confirmé. L’équipe doit encore valider votre inscription.'
                    : 'Le statut de votre inscription à « '.$this->registration->formation->title.' » a été mis à jour.'),
            'registration_id' => $this->registration->getKey(),
            'formation_id' => $this->registration->formation_id,
            'formation_title' => $this->registration->formation->title,
            'status' => $this->registration->status,
            'url' => route($hasImmediateAccess ? 'formations.learn' : 'formations.show', ['formation' => $this->registration->formation->slug]),
        ];
    }
}
