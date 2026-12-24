<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\AnnouncementRegistrationLink;
use Illuminate\Database\Seeder;

class AnnouncementRegistrationLinkSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        Announcement::query()->each(function (Announcement $announcement): void {
            foreach (['expired', 'used'] as $state) {
                $seed = sprintf('demo-announcement-registration-link:%s:%s', $announcement->getKey(), $state);

                AnnouncementRegistrationLink::query()->firstOrCreate(
                    ['token_hash' => hash('sha256', $seed)],
                    [
                        'announcement_id' => $announcement->getKey(),
                        'expires_at' => now()->subDay(),
                        'used_at' => $state === 'used' ? now()->subHour() : null,
                    ],
                );
            }
        });
    }
}
