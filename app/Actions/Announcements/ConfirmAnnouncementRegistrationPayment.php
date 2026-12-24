<?php

namespace App\Actions\Announcements;

use App\Models\AnnouncementRegistration;
use App\Notifications\AnnouncementAccessAvailable;
use App\Notifications\AnnouncementRegistrationPaid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as LaravelNotification;

class ConfirmAnnouncementRegistrationPayment
{
    public function __invoke(AnnouncementRegistration $registration): bool
    {
        $wasConfirmed = DB::transaction(function () use ($registration): bool {
            $lockedRegistration = AnnouncementRegistration::query()
                ->lockForUpdate()
                ->find($registration->getKey());

            if (! $lockedRegistration?->needsPaymentConfirmation()) {
                return false;
            }

            $lockedRegistration->update([
                'payment_status' => AnnouncementRegistration::PAYMENT_PAID,
                'paid_at' => now(),
            ]);

            return true;
        });

        if (! $wasConfirmed) {
            return false;
        }

        $registration->refresh()->loadMissing(['announcement', 'user']);

        $paymentReceipt = new AnnouncementRegistrationPaid($registration);

        if ($registration->user !== null) {
            $registration->user->notify($paymentReceipt);
        } else {
            LaravelNotification::route('mail', $registration->email)
                ->notify($paymentReceipt);
        }

        $registration->user?->notify(new AnnouncementAccessAvailable($registration));

        return true;
    }
}
