<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use App\Services\AnnouncementEventAccessLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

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
                ->subject(__('Votre place est réservée · :title', ['title' => $announcement->localized('title')]))
                ->greeting(__('Bonjour :name !', ['name' => $this->registration->full_name]))
                ->line(__('Votre inscription gratuite est confirmée.'));

            if ($announcement->event_starts_at) {
                $message->line(__('Date : :date', ['date' => $announcement->event_starts_at->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i')]));
            }

            if (filled($announcement->event_location)) {
                $message->line(__('Lieu ou plateforme : :location', ['location' => $announcement->localized('event_location')]));
            }

            $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $this->registration);
            if ($eventAccessUrl !== null) {
                $message->action($announcement->localized('action_text') ?: __('Accéder à l’événement'), $eventAccessUrl);
            }

            return $message
                ->line(__('Conservez ce message : il contient les informations utiles pour votre participation.'))
                ->salutation(__('L’équipe :app', ['app' => config('app.name')]));
        }

        $message = (new MailMessage)
            ->subject(__('Inscription reçue · :title', ['title' => $announcement->localized('title')]))
            ->greeting(__('Bonjour :name !', ['name' => $this->registration->full_name]))
            ->line(__('Votre demande de place a bien été enregistrée.'))
            ->line(__('Montant : :amount', ['amount' => Number::currency((float) $this->registration->amount, $this->registration->currency, locale: app()->getLocale())]))
            ->line(__('Référence communiquée : :reference', ['reference' => $this->registration->payment_reference]))
            ->line(__('Votre inscription sera confirmée après vérification du règlement. Le lien d’accès sera envoyé par e-mail dès sa validation.'));

        if (filled($announcement->payment_instructions)) {
            $message->line(__('Rappel des modalités de règlement :'))
                ->line($announcement->localized('payment_instructions'));
        }

        return $message->line(__('Merci pour votre confiance.'))
            ->salutation(__('L’équipe :app', ['app' => config('app.name')]));
    }
}
