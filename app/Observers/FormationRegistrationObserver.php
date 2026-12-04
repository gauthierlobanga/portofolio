<?php

namespace App\Observers;

use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Notifications\FormationPaymentReceipt;

final class FormationRegistrationObserver
{
    public function created(FormationRegistration|FormationModulePurchase $payment): void
    {
        $this->notifyIfPaid($payment);
    }

    public function updated(FormationRegistration|FormationModulePurchase $payment): void
    {
        $hasJustBeenPaid = match (true) {
            $payment instanceof FormationRegistration => $payment->wasChanged('payment_status')
                && $payment->payment_status === FormationRegistration::PAYMENT_PAID,
            $payment instanceof FormationModulePurchase => $payment->wasChanged('status')
                && $payment->status === FormationModulePurchase::STATUS_PAID,
        };

        if (! $hasJustBeenPaid) {
            return;
        }

        $this->notifyIfPaid($payment);
    }

    private function notifyIfPaid(FormationRegistration|FormationModulePurchase $payment): void
    {
        $isPaid = match (true) {
            $payment instanceof FormationRegistration => $payment->payment_status === FormationRegistration::PAYMENT_PAID,
            $payment instanceof FormationModulePurchase => $payment->status === FormationModulePurchase::STATUS_PAID,
        };

        if (! $isPaid) {
            return;
        }

        $payment->loadMissing($payment instanceof FormationRegistration ? ['user', 'formation'] : ['user', 'module.formation']);
        $formationExists = $payment instanceof FormationRegistration
            ? $payment->formation !== null
            : $payment->module?->formation !== null;

        if ($payment->user && $formationExists) {
            $payment->user->notify(new FormationPaymentReceipt($payment));
        }
    }
}
