<?php

namespace App\Notifications;

use App\Models\Formation;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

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
            ->line(__('Nous avons confirmé votre paiement pour « :description » dans la formation « :formation ».', [
                'description' => $description,
                'formation' => $formation->localized('title'),
            ]))
            ->line(__('Montant reçu : :amount.', ['amount' => Number::currency((float) $amount, $currency, locale: app()->getLocale())]));

        if (filled($reference)) {
            $message->line(__('Référence : :reference.', ['reference' => $reference]));
        }

        if ($paidAt) {
            $message->line(__('Paiement confirmé le :date.', ['date' => $paidAt->translatedFormat('j F Y à H:i')]));
        }

        return $message->action(__('Accéder à la formation'), route('formations.show', ['formation' => $formation->slug]));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        [$formation, $description, $amount, $currency, $reference, $paidAt] = $this->receiptDetails();

        return [
            'type' => 'formation_payment_receipt',
            'title' => __('Paiement confirmé'),
            'message' => __('Paiement de :amount confirmé pour « :description ».', [
                'amount' => Number::currency((float) $amount, $currency, locale: app()->getLocale()),
                'description' => $description,
            ]),
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->localized('title'),
            'amount' => $amount,
            'currency' => $currency,
            'payment_reference' => $reference,
            'paid_at' => $paidAt?->toIso8601String(),
            'url' => route('formations.show', ['formation' => $formation->slug]),
        ];
    }

    /**
     * @return array{0: Formation, 1: string, 2: float|string|null, 3: string, 4: string|null, 5: CarbonImmutable|null}
     */
    private function receiptDetails(): array
    {
        if ($this->payment instanceof FormationRegistration) {
            $this->payment->loadMissing('formation');

            return [
                $this->payment->formation,
                __('la formation'),
                $this->payment->amount,
                $this->payment->currency,
                $this->payment->payment_reference,
                $this->receiptDate($this->payment->approved_at ?? $this->payment->updated_at),
            ];
        }

        $this->payment->loadMissing('module.formation');
        $module = $this->payment->module;

        return [
            $module->formation,
            __('le module « :title »', ['title' => $module->localized('title')]),
            $this->payment->amount,
            $this->payment->currency,
            $this->payment->payment_reference,
            $this->receiptDate($this->payment->approved_at ?? $this->payment->updated_at),
        ];
    }

    private function receiptDate(CarbonImmutable|string|null $date): ?CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date;
        }

        return is_string($date) ? CarbonImmutable::parse($date) : null;
    }
}
