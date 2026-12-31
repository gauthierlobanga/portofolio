<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

final class SendActiveAnnouncementNotifications extends Command
{
    protected $signature = 'app:send-active-announcement-notifications';

    protected $description = 'Notifie les comptes concernés lors de la publication d’une annonce';

    public function handle(): int
    {
        Announcement::query()
            ->where('is_active', true)
            ->whereNull('notifications_dispatched_at')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->lazyById(100)
            ->each(function (Announcement $announcement): void {
                $recipients = $this->recipientsFor($announcement);

                $recipients->chunkById(100, function ($users) use ($announcement): void {
                    Notification::send($users, new AnnouncementPublished($announcement));
                });

                $announcement->updateQuietly(['notifications_dispatched_at' => now()]);
            });

        return self::SUCCESS;
    }

    /** @return Builder<User> */
    private function recipientsFor(Announcement $announcement): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->when($announcement->target_audience === 'vendors', fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['trainer', 'formateur', 'super_admin', 'admin', 'Manager'])))
            ->when($announcement->target_audience === 'buyers', fn ($query) => $query->whereHas('formationRegistrations', fn ($registrations) => $registrations
                ->withActiveAccess()))
            ->when($announcement->target_audience === 'all', fn ($query) => $query);
    }
}
