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
        return $this->preferredChannels($notifiable, 'learner', 'announcements', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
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

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->registration->loadMissing('formation');
        $formation = $this->registration->formation;
        $formationTitle = $formation instanceof Formation ? $formation->title : 'votre formation';
        $formationShowUrl = $formation instanceof Formation
            ? route('formations.show', ['formation' => $formation->slug])
            : route('formations.suivi');
        $formationLearnUrl = $formation instanceof Formation
            ? route('formations.learn', ['formation' => $formation->slug])
            : route('formations.suivi');
        $hasImmediateAccess = $this->registration->hasActiveAccess();
        $paymentNeedsApproval = $this->registration->status === FormationRegistration::STATUS_PENDING
            && $this->registration->payment_status === FormationRegistration::PAYMENT_PAID;

        if ($hasImmediateAccess) {
            return new WebPushMessage(
                title: 'Inscription acceptée : '.$formationTitle,
                body: 'Vous avez accès à la formation. Commencez par le module 1.',
                tag: 'inscription-'.$this->registration->getKey(),
                url: $formationLearnUrl,
                actions: [
                    ['action' => 'open', 'title' => 'Commencer'],
                    ['action' => 'secondary', 'title' => 'Voir le programme', 'url' => $formationShowUrl],
                ],
                type: 'formation_registration_status_changed',
            );
        }

        return new WebPushMessage(
            title: $paymentNeedsApproval ? 'Inscription en cours de validation' : 'Mise à jour : '.$formationTitle,
            body: $paymentNeedsApproval
                ? 'Formation '.$formationTitle.' : votre dossier est en cours de validation par l’équipe.'
                : 'Le statut de votre inscription à '.$formationTitle.' a été mis à jour.',
            tag: 'inscription-'.$this->registration->getKey(),
            url: $formationShowUrl,
            actions: [
                ['action' => 'open', 'title' => 'Voir le détail'],
            ],
            type: 'formation_registration_status_changed',
        );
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
