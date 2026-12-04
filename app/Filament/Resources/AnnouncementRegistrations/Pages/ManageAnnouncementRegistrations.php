<?php

namespace App\Filament\Resources\AnnouncementRegistrations\Pages;

use App\Filament\Resources\AnnouncementRegistrations\AnnouncementRegistrationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAnnouncementRegistrations extends ManageRecords
{
    protected static string $resource = AnnouncementRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
