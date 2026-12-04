<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AnnouncementRegistrationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public AnnouncementRegistration $registration) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $announcement = $this->registration->announcement;

        if ($this->registration->payment_status === AnnouncementRegistration::PAYMENT_FREE) {
            $message = (new MailMessage)
                ->subject('Votre place est réservée · '.$announcement->title)
                ->greeting('Bonjour '.$this->registration->full_name.' !')
                ->line('Votre inscription gratuite est confirmée.');

            if ($announcement->event_starts_at) {
                $message->line('Date : '.$announcement->event_starts_at->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i'));
            }

            if (filled($announcement->event_location)) {
                $message->line('Lieu ou plateforme : '.$announcement->event_location);
            }

            if (filled($announcement->action_url)) {
                $message->action($announcement->action_text ?: 'Accéder à l’événement', $announcement->action_url);
            }

            return $message
                ->line('Conservez ce message : il contient les informations utiles pour votre participation.')
                ->salutation('L’équipe '.config('app.name'));
        }

        $message = (new MailMessage)
            ->subject('Inscription reçue · '.$announcement->title)
            ->greeting('Bonjour '.$this->registration->full_name.' !')
            ->line('Votre demande de place a bien été enregistrée.')
            ->line('Montant : '.number_format((float) $this->registration->amount, 2, ',', ' ').' '.$this->registration->currency)
            ->line('Référence communiquée : '.$this->registration->payment_reference)
            ->line('Votre inscription sera confirmée après vérification du règlement. Le lien d’accès sera envoyé par e-mail dès sa validation.');

        if (filled($announcement->payment_instructions)) {
            $message->line('Rappel des modalités de règlement :')
                ->line($announcement->payment_instructions);
        }

        return $message->line('Merci pour votre confiance.')
            ->salutation('L’équipe '.config('app.name'));
    }
}
