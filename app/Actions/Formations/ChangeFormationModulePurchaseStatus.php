<?php

namespace App\Actions\Formations;

use App\Models\FormationModulePurchase;
use App\Notifications\FormationModulePurchaseStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeFormationModulePurchaseStatus
{
    public function __invoke(FormationModulePurchase $purchase, string $status): FormationModulePurchase
    {
        $updatedPurchase = DB::transaction(function () use ($purchase, $status): FormationModulePurchase {
            $lockedPurchase = FormationModulePurchase::query()
                ->with(['module.formation', 'user'])
                ->lockForUpdate()
                ->findOrFail($purchase->getKey());

            $allowedTransitions = match ($lockedPurchase->status) {
                FormationModulePurchase::STATUS_PENDING => [
                    FormationModulePurchase::STATUS_PAID,
                    FormationModulePurchase::STATUS_REJECTED,
                ],
                FormationModulePurchase::STATUS_PAID => [FormationModulePurchase::STATUS_REFUNDED],
                default => [],
            };

            if (! in_array($status, $allowedTransitions, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cette transition de paiement n’est pas autorisée.',
                ]);
            }

            if ($status === FormationModulePurchase::STATUS_PAID) {
                $module = $lockedPurchase->module;
                $formation = $module?->formation;

                if (! $module || ! $module->is_active
                    || ! $module->is_paid
                    || (float) ($module->price ?? 0) <= 0
                    || ! $formation
                    || ! $formation->is_active
                    || ! $formation->published_at?->isPast()
                    || (float) ($formation->price ?? 0) > 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Ce module n’est plus éligible à un achat séparé.',
                    ]);
                }

                if (! $formation->canAccessLearningContent($lockedPurchase->user)) {
                    throw ValidationException::withMessages([
                        'status' => 'Une inscription gratuite approuvée est requise pour débloquer ce module.',
                    ]);
                }
            }

            $lockedPurchase->update(['status' => $status]);

            return $lockedPurchase;
        }, attempts: 3);

        $updatedPurchase->user->notify(new FormationModulePurchaseStatusChanged($updatedPurchase));

        return $updatedPurchase;
    }
}
