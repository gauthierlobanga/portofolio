<?php

namespace App\Actions\Formations;

use App\Exceptions\Formations\FormationRegistrationException;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RegisterForFormation
{
    public function __invoke(
        Formation $formation,
        User $user,
        string $message,
        bool $termsAccepted,
        ?string $paymentReference = null,
        array $details = [],
    ): FormationRegistration {
        if (! $termsAccepted) {
            throw new FormationRegistrationException('Vous devez accepter les conditions d’inscription.');
        }

        if (! $user->hasVerifiedEmail()) {
            throw new FormationRegistrationException('Votre adresse email doit être vérifiée avant l’inscription.');
        }

        if ($user->hasActivePremiumSubscription()) {
            throw new FormationRegistrationException('Votre abonnement Premium vous donne déjà accès à toutes les formations.');
        }

        return DB::transaction(function () use ($formation, $user, $message, $paymentReference, $details): FormationRegistration {
            $lockedFormation = Formation::query()
                ->lockForUpdate()
                ->whereKey($formation->getKey())
                ->firstOrFail();

            if (! $lockedFormation->acceptsRegistrations()) {
                throw new FormationRegistrationException('Les inscriptions pour cette formation sont fermées.');
            }

            if (! $lockedFormation->hasPassedAdmissionTest($user)) {
                throw new FormationRegistrationException('Réussissez le test d’admission avant de vous inscrire à cette formation.');
            }

            $existing = FormationRegistration::withTrashed()
                ->whereBelongsTo($lockedFormation, 'formation')
                ->whereBelongsTo($user)
                ->first();

            if ($existing?->isOpen() && ! $existing->trashed()) {
                throw new FormationRegistrationException('Vous êtes déjà inscrit à cette formation.');
            }

            $occupiedSeats = FormationRegistration::query()
                ->whereBelongsTo($lockedFormation, 'formation')
                ->activeForCapacity()
                ->count();

            $isFull = $lockedFormation->capacity !== null
                && $occupiedSeats >= $lockedFormation->capacity;
            $requiresPayment = $lockedFormation->currentPrice() > 0;
            $status = $isFull
                ? FormationRegistration::STATUS_WAITLISTED
                : ($requiresPayment || $lockedFormation->requires_registration_approval
                    ? FormationRegistration::STATUS_PENDING
                    : FormationRegistration::STATUS_APPROVED);

            $registrationData = [
                'formation_id' => $lockedFormation->getKey(),
                'user_id' => $user->getKey(),
                'status' => $status,
                'payment_status' => $requiresPayment
                    ? FormationRegistration::PAYMENT_PENDING
                    : ((float) $lockedFormation->price > 0 ? FormationRegistration::PAYMENT_PAID : FormationRegistration::PAYMENT_FREE),
                'amount' => $lockedFormation->currentPrice(),
                'currency' => $lockedFormation->currency ?: 'USD',
                'payment_method' => null,
                'payment_provider' => null,
                'attendance_status' => FormationRegistration::ATTENDANCE_REGISTERED,
                'terms_accepted_at' => now(),
                'approved_at' => $status === FormationRegistration::STATUS_APPROVED ? now() : null,
                'cancelled_at' => null,
                'access_expires_at' => null,
                'access_expiry_reminded_at' => null,
                'in_person_session_reminded_at' => null,
                'message' => trim($message) ?: null,
                'payment_reference' => trim((string) $paymentReference) ?: null,
                'registration_details' => $details,
                'admin_notes' => null,
            ];

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->fill($registrationData);
                $existing->save();

                return $existing->load(['formation', 'user']);
            }

            return FormationRegistration::query()
                ->create($registrationData)
                ->load(['formation', 'user']);
        }, attempts: 3);
    }
}
