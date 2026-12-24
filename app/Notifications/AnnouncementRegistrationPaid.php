<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Services\AnnouncementEventAccessLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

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
            ->subject(__('Reçu de paiement · :title', ['title' => $announcement->localized('title')]))
            ->greeting(__('Bonjour :name !', ['name' => $this->registration->full_name]))
            ->line(__('Votre paiement a été vérifié et votre inscription est confirmée.'))
            ->line(__('Événement : :title', ['title' => $announcement->localized('title')]))
            ->line(__('Montant confirmé : :amount', ['amount' => Number::currency((float) $this->registration->amount, $this->registration->currency, locale: app()->getLocale())]));

        if (filled($this->registration->payment_reference)) {
            $mail->line(__('Référence de paiement : :reference', ['reference' => $this->registration->payment_reference]));
        }

        if ($this->registration->paid_at !== null) {
            $mail->line(__('Paiement confirmé le :date (heure de Kinshasa).', ['date' => $this->registration->paid_at->timezone('Africa/Kinshasa')->translatedFormat('j F Y à H:i')]));
        }

        if ($announcement->event_starts_at) {
            $mail->line(__('Date : :date', ['date' => $announcement->event_starts_at->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i')]));
        }

        if (filled($announcement->event_location)) {
            $mail->line(__('Lieu ou plateforme : :location', ['location' => $announcement->localized('event_location')]));
        }

        $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $this->registration);
        if ($eventAccessUrl !== null) {
            $mail->action($announcement->localized('action_text') ?: __('Accéder à l’événement'), $eventAccessUrl);
        }

        return $mail->line(__('Conservez ce message : il contient les informations réservées aux participants inscrits.'))
            ->salutation(__('L’équipe :app', ['app' => config('app.name')]));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->registration->loadMissing('announcement');
        $announcement = $this->registration->announcement;

        return [
            'type' => 'announcement_registration_paid',
            'title' => __('Paiement confirmé · :title', ['title' => $announcement->localized('title')]),
            'message' => __('Votre paiement de :amount a été confirmé.', ['amount' => Number::currency((float) $this->registration->amount, $this->registration->currency, locale: app()->getLocale())]),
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
