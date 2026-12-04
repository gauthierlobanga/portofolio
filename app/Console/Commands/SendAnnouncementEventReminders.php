<?php

namespace App\Console\Commands;

use App\Models\AnnouncementRegistration;
use App\Notifications\AnnouncementEventReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class SendAnnouncementEventReminders extends Command
{
    protected $signature = 'app:send-announcement-event-reminders';

    protected $description = 'Envoie les rappels d’événement par le canal choisi par les participants';

    public function handle(): int
    {
        $eventDate = CarbonImmutable::now('Africa/Kinshasa')->addDay();
        $eventDayStartsAt = $eventDate->startOfDay()->utc();
        $eventDayEndsAt = $eventDate->addDay()->startOfDay()->utc();
        $sentCount = 0;

        AnnouncementRegistration::query()
            ->with('announcement')
            ->where('reminders_opt_in', true)
            ->whereNull('event_reminder_sent_at')
            ->whereIn('payment_status', [
                AnnouncementRegistration::PAYMENT_FREE,
                AnnouncementRegistration::PAYMENT_PAID,
            ])
            ->whereHas('announcement', fn (Builder $announcement): Builder => $announcement
                ->where('is_active', true)
                ->whereNotNull('event_type')
                ->whereNotNull('event_starts_at')
                ->where('event_starts_at', '>=', $eventDayStartsAt)
                ->where('event_starts_at', '<', $eventDayEndsAt))
            ->lazyById(100)
            ->each(function (AnnouncementRegistration $registration) use (&$sentCount, $eventDayStartsAt, $eventDayEndsAt): void {
                $wasQueued = DB::transaction(function () use ($registration, $eventDayStartsAt, $eventDayEndsAt): bool {
                    $lockedRegistration = AnnouncementRegistration::query()
                        ->whereKey($registration->getKey())
                        ->lockForUpdate()
                        ->first();

                    if ($lockedRegistration === null
                        || $lockedRegistration->event_reminder_sent_at !== null
                        || ! $lockedRegistration->reminders_opt_in
                        || ! in_array($lockedRegistration->payment_status, [
                            AnnouncementRegistration::PAYMENT_FREE,
                            AnnouncementRegistration::PAYMENT_PAID,
                        ], true)) {
                        return false;
                    }

                    $lockedRegistration->load('announcement');
                    $announcement = $lockedRegistration->announcement;
                    $eventStartsAt = $announcement?->event_starts_at;

                    if ($announcement === null
                        || ! $announcement->is_active
                        || ! filled($announcement->event_type)
                        || $eventStartsAt === null
                        || $eventStartsAt->lt($eventDayStartsAt)
                        || $eventStartsAt->gte($eventDayEndsAt)) {
                        return false;
                    }

                    $lockedRegistration->notify(new AnnouncementEventReminder($lockedRegistration));

                    $lockedRegistration->forceFill(['event_reminder_sent_at' => now()])->saveQuietly();

                    return true;
                }, attempts: 3);

                if ($wasQueued) {
                    $sentCount++;
                }
            });

        $this->info("{$sentCount} rappel(s) d’événement ajouté(s) à la file d’envoi.");

        return self::SUCCESS;
    }
}
