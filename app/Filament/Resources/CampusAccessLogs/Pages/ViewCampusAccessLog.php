<?php

namespace App\Filament\Resources\CampusAccessLogs\Pages;

use App\Filament\Resources\CampusAccessLogs\CampusAccessLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusAccessLog extends ViewRecord
{
    protected static string $resource = CampusAccessLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
