<?php

namespace App\Actions\Announcements;

use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateAnnouncementRegistrationAttendance
{
    public function __invoke(AnnouncementRegistration $registration, User $actor, string $attendanceStatus): bool
    {
        if (! in_array($attendanceStatus, [AnnouncementRegistration::ATTENDANCE_ATTENDED, AnnouncementRegistration::ATTENDANCE_ABSENT], true)) {
            return false;
        }

        return DB::transaction(function () use ($registration, $actor, $attendanceStatus): bool {
            $lockedRegistration = AnnouncementRegistration::query()
                ->with('announcement')
                ->lockForUpdate()
                ->find($registration->getKey());

            if (! $lockedRegistration?->canUpdateAttendance()) {
                return false;
            }

            if ($attendanceStatus === AnnouncementRegistration::ATTENDANCE_ABSENT) {
                $eventEndsAt = $lockedRegistration->announcement?->event_ends_at;

                if ($eventEndsAt === null || $eventEndsAt->isFuture()) {
                    return false;
                }
            }

            if ($lockedRegistration->attendance_status === $attendanceStatus) {
                return true;
            }

            $lockedRegistration->update([
                'attendance_status' => $attendanceStatus,
                'attendance_marked_at' => now(),
                'attendance_marked_by' => $actor->getKey(),
            ]);

            return true;
        });
    }
}
