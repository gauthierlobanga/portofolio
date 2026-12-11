<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use Illuminate\Support\Facades\URL;

class AnnouncementEventAccessLink
{
    public function make(Announcement $announcement, ?AnnouncementRegistration $registration = null): ?string
    {
        $expiresAt = $announcement->eventAccessExpiresAt();

        if ($announcement->eventAccessIsExpired() || $expiresAt === null || $announcement->eventAccessTargetUrl() === null) {
            return null;
        }

        $parameters = ['announcement' => $announcement];

        if ($registration !== null) {
            if ((string) $registration->announcement_id !== (string) $announcement->getKey()) {
                return null;
            }

            $parameters['registration'] = $registration;
        }

        return URL::temporarySignedRoute('events.access', $expiresAt, $parameters);
    }
}
