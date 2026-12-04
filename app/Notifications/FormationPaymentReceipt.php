<?php

namespace App\Notifications;

use App\Models\Formation;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FormationPaymentReceipt extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public FormationRegistration|FormationModulePurchase $payment)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$formation, $description, $amount, $currency, $reference, $paidAt] = $this->receiptDetails();

        $message = (new MailMessage)
            ->subject('Votre reçu de paiement GauDev')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Nous avons confirmé votre paiement pour « '.$description.' » dans la formation « '.$formation->title.' ».')
            ->line('Montant reçu : '.number_format((float) $amount, 2, ',', ' ').' '.$currency.'.');

        if (filled($reference)) {
            $message->line('Référence : '.$reference.'.');
        }

        if ($paidAt) {
            $message->line('Paiement confirmé le '.$paidAt->translatedFormat('j F Y à H:i').'.');
        }

        return $message->action('Accéder à la formation', route('formations.show', ['formation' => $formation->slug]));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        [$formation, $description, $amount, $currency, $reference, $paidAt] = $this->receiptDetails();

        return [
            'type' => 'formation_payment_receipt',
            'title' => 'Paiement confirmé',
            'message' => 'Paiement de '.number_format((float) $amount, 2, ',', ' ').' '.$currency.' confirmé pour « '.$description.' ».',
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'amount' => $amount,
            'currency' => $currency,
            'payment_reference' => $reference,
            'paid_at' => $paidAt?->toIso8601String(),
            'url' => route('formations.show', ['formation' => $formation->slug]),
        ];
    }

    /**
     * @return array{0: Formation, 1: string, 2: string|null, 3: string, 4: string|null, 5: \DateTimeInterface|null}
     */
    private function receiptDetails(): array
    {
        if ($this->payment instanceof FormationRegistration) {
            $this->payment->loadMissing('formation');

            return [
                $this->payment->formation,
                'la formation',
                $this->payment->amount,
                $this->payment->currency,
                $this->payment->payment_reference,
                $this->payment->approved_at ?? $this->payment->updated_at,
            ];
        }

        $this->payment->loadMissing('module.formation');
        $module = $this->payment->module;

        return [
            $module->formation,
            'le module « '.$module->title.' »',
            $this->payment->amount,
            $this->payment->currency,
            $this->payment->payment_reference,
            $this->payment->approved_at ?? $this->payment->updated_at,
        ];
    }
}
