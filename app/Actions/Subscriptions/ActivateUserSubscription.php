<?php

namespace App\Actions\Subscriptions;

use App\Models\UserSubscription;
use App\Notifications\SubscriptionStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActivateUserSubscription
{
    public function __invoke(UserSubscription $subscription, string $targetStatus, ?string $adminNotes = null): UserSubscription
    {
        $updated = DB::transaction(function () use ($subscription, $targetStatus, $adminNotes): UserSubscription {
            $locked = UserSubscription::query()
                ->with(['plan', 'user'])
                ->lockForUpdate()
                ->findOrFail($subscription->getKey());

            if (! in_array($targetStatus, [
                UserSubscription::STATUS_ACTIVE,
                UserSubscription::STATUS_REJECTED,
                UserSubscription::STATUS_CANCELLED,
                UserSubscription::STATUS_EXPIRED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Statut d’abonnement invalide.'),
                ]);
            }

            if ($targetStatus === UserSubscription::STATUS_ACTIVE) {
                $days = $locked->plan?->durationDays() ?? 30;
                $startsAt = now();
                $endsAt = $locked->ends_at && $locked->ends_at->isFuture()
                    ? $locked->ends_at
                    : $startsAt->copy()->addDays($days);

                $locked->forceFill([
                    'status' => UserSubscription::STATUS_ACTIVE,
                    'starts_at' => $locked->starts_at ?? $startsAt,
                    'ends_at' => $endsAt,
                    'approved_at' => $locked->approved_at ?? now(),
                    'cancelled_at' => null,
                    'admin_notes' => $adminNotes ?? $locked->admin_notes,
                ])->save();
            } else {
                $locked->forceFill([
                    'status' => $targetStatus,
                    'cancelled_at' => $targetStatus === UserSubscription::STATUS_CANCELLED ? now() : $locked->cancelled_at,
                    'admin_notes' => $adminNotes ?? $locked->admin_notes,
                ])->save();
            }

            return $locked->fresh(['plan', 'user']) ?? $locked;
        });

        if ($updated->user !== null) {
            $updated->user->notify(new SubscriptionStatusChangedNotification($updated));
        }

        return $updated;
    }
}
