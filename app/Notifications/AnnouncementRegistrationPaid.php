<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AnnouncementRegistrationPaid extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public AnnouncementRegistration $registration)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? ['mail', 'database'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $announcement = $this->registration->announcement;
        $mail = (new MailMessage)
            ->subject('Reçu de paiement · '.$announcement->title)
            ->greeting('Bonjour '.$this->registration->full_name.' !')
            ->line('Votre paiement a été vérifié et votre inscription est confirmée.')
            ->line('Événement : '.$announcement->title)
            ->line('Montant confirmé : '.number_format((float) $this->registration->amount, 2, ',', ' ').' '.$this->registration->currency);

        if (filled($this->registration->payment_reference)) {
            $mail->line('Référence de paiement : '.$this->registration->payment_reference);
        }

        if ($this->registration->paid_at !== null) {
            $mail->line('Paiement confirmé le '.$this->registration->paid_at->timezone('Africa/Kinshasa')->translatedFormat('j F Y à H:i').' (heure de Kinshasa).');
        }

        if ($announcement->event_starts_at) {
            $mail->line('Date : '.$announcement->event_starts_at->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i'));
        }

        if (filled($announcement->event_location)) {
            $mail->line('Lieu ou plateforme : '.$announcement->event_location);
        }

        if (filled($announcement->action_url)) {
            $mail->action($announcement->action_text ?: 'Accéder à l’événement', $announcement->action_url);
        }

        return $mail->line('Conservez ce message : il contient les informations réservées aux participants inscrits.')
            ->salutation('L’équipe '.config('app.name'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->registration->loadMissing('announcement');
        $announcement = $this->registration->announcement;

        return [
            'type' => 'announcement_registration_paid',
            'title' => 'Paiement confirmé · '.$announcement->title,
            'message' => 'Votre paiement de '.number_format((float) $this->registration->amount, 2, ',', ' ').' '.$this->registration->currency.' a été confirmé.',
            'announcement_id' => $announcement->getKey(),
            'registration_id' => $this->registration->getKey(),
            'amount' => $this->registration->amount,
            'currency' => $this->registration->currency,
            'payment_reference' => $this->registration->payment_reference,
            'paid_at' => $this->registration->paid_at?->toIso8601String(),
            'event_starts_at' => $announcement->event_starts_at?->timezone('Africa/Kinshasa')->toIso8601String(),
            'url' => route('dashboard.events'),
        ];
    }
}
