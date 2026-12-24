<?php

namespace App\Console\Commands;

use App\Models\CampusMeeting;
use App\Models\User;
use App\Notifications\CampusUpdateNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:send-campus-meeting-reminders')]
#[Description('Envoie les rappels des rendez-vous Campus à leurs apprenants')]
final class SendCampusMeetingReminders extends Command
{
    private const REMINDER_WINDOWS = [
        'one_hour' => 60,
        'thirty_minutes' => 30,
        'at_time' => 0,
    ];

    private const DISPATCH_GRACE_MINUTES = 2;

    public function handle(): int
    {
        $sentCount = 0;

        foreach (self::REMINDER_WINDOWS as $reminderType => $minutesBefore) {
            $now = now();
            $earliestStartAt = $now->copy()->addMinutes($minutesBefore - self::DISPATCH_GRACE_MINUTES);
            $latestStartAt = $now->copy()->addMinutes($minutesBefore);

            CampusMeeting::query()
                ->with('student')
                ->where('status', 'confirmed')
                ->whereNotNull('starts_at')
                ->whereBetween('starts_at', [$earliestStartAt, $latestStartAt])
                ->lazyById(100)
                ->each(function (CampusMeeting $meeting) use (&$sentCount, $reminderType, $minutesBefore): void {
                    if ($this->sendReminder($meeting, $reminderType, $minutesBefore)) {
                        $sentCount++;
                    }
                });
        }

        $this->info("{$sentCount} rappel(s) de rendez-vous Campus envoyé(s).");

        return self::SUCCESS;
    }

    private function sendReminder(CampusMeeting $meeting, string $reminderType, int $minutesBefore): bool
    {
        return DB::transaction(function () use ($meeting, $reminderType, $minutesBefore): bool {
            $lockedMeeting = CampusMeeting::query()
                ->whereKey($meeting->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedMeeting === null || $lockedMeeting->status !== 'confirmed' || $lockedMeeting->starts_at === null) {
                return false;
            }

            $student = $lockedMeeting->student;

            if (! $student instanceof User || ! $student->is_active) {
                return false;
            }

            $now = now();
            $reminderDueAt = $lockedMeeting->starts_at->copy()->subMinutes($minutesBefore);

            if ($reminderDueAt->isFuture() || $reminderDueAt->lt($now->copy()->subMinutes(self::DISPATCH_GRACE_MINUTES))) {
                return false;
            }

            $meetingStartsAt = $lockedMeeting->starts_at->toIso8601String();
            $alreadySent = $student->notifications()
                ->where('type', CampusUpdateNotification::class)
                ->where('data->update_type', 'meeting_reminder')
                ->where('data->context->meeting_id', (string) $lockedMeeting->getKey())
                ->where('data->context->reminder_type', $reminderType)
                ->where('data->context->meeting_starts_at', $meetingStartsAt)
                ->exists();

            if ($alreadySent) {
                return false;
            }

            $student->notify(new CampusUpdateNotification(
                __('campus.meeting_reminders.'.$reminderType.'.title'),
                __('campus.meeting_reminders.'.$reminderType.'.message', [
                    'topic' => $lockedMeeting->topic,
                    'time' => $lockedMeeting->starts_at->translatedFormat('H:i'),
                ]),
                route('dashboard.campus'),
                'meeting_reminder',
                [
                    'meeting_id' => (string) $lockedMeeting->getKey(),
                    'reminder_type' => $reminderType,
                    'meeting_starts_at' => $meetingStartsAt,
                ],
            ));

            return true;
        }, attempts: 3);
    }
}
