<?php

namespace App\Notifications;

use App\Models\FormationRegistration;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

final class FormationRegistrationAdminAlert extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationRegistration $registration)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable
            ? ['mail']
            : $this->preferredChannels($notifiable, 'trainer', 'registrations', ['mail', 'database', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $registration = $this->registration->loadMissing(['formation', 'user']);
        $isConfirmedFreeRegistration = $registration->hasActiveAccess()
            && $registration->payment_status === FormationRegistration::PAYMENT_FREE;
        $details = (new MailMessage)
            ->subject($isConfirmedFreeRegistration ? 'Nouvelle inscription gratuite confirmée' : 'Nouvelle demande d’inscription')
            ->greeting($isConfirmedFreeRegistration ? 'Nouvelle inscription confirmée' : 'Nouvelle inscription à traiter')
            ->line($isConfirmedFreeRegistration
                ? $registration->user->name.' vient de s’inscrire à « '.$registration->formation->title.' ». Son accès est ouvert.'
                : $registration->user->name.' demande une inscription à « '.$registration->formation->title.' ».')
            ->line('Adresse e-mail : '.$registration->user->email);

        if (filled($registration->user->telephone)) {
            $details->line('Téléphone : '.$registration->user->telephone);
        }

        $details->line('Statut : '.(FormationRegistration::statusOptions()[$registration->status] ?? $registration->status))
            ->line('Paiement : '.(FormationRegistration::paymentStatusOptions()[$registration->payment_status] ?? $registration->payment_status));

        if ($registration->amount !== null && (float) $registration->amount > 0) {
            $details->line(__('Montant : :amount', ['amount' => Number::currency((float) $registration->amount, $registration->currency, locale: app()->getLocale())]));
        }

        if (filled($registration->message)) {
            $details->line('Message de l’apprenant : '.$registration->message);
        }

        return $details->action('Ouvrir la gestion des inscriptions', route('filament.admin.resources.formation-registrations.index'));
    }

    public function toArray(object $notifiable): array
    {
        $registration = $this->registration->loadMissing(['formation', 'user']);
        $isConfirmedFreeRegistration = $registration->hasActiveAccess()
            && $registration->payment_status === FormationRegistration::PAYMENT_FREE;

        return [
            'type' => 'formation_registration_admin_alert',
            'title' => $isConfirmedFreeRegistration ? 'Nouvelle inscription gratuite' : 'Nouvelle demande d’inscription',
            'message' => $isConfirmedFreeRegistration
                ? $registration->user->name.' est maintenant inscrit·e à « '.$registration->formation->title.' ».'
                : $registration->user->name.' demande une inscription à « '.$registration->formation->title.' ».',
            'registration_id' => $registration->getKey(),
            'formation_id' => $registration->formation_id,
            'formation_title' => $registration->formation->title,
            'participant_name' => $registration->user->name,
            'participant_email' => $registration->user->email,
            'participant_telephone' => $registration->user->telephone,
            'status' => $registration->status,
            'payment_status' => $registration->payment_status,
            'amount' => $registration->amount,
            'currency' => $registration->currency,
            'student_message' => $registration->message,
            'url' => route('filament.admin.resources.formation-registrations.index'),
        ];
    }
}
