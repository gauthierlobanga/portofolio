<?php

namespace App\Filament\Resources\CampusAccessLogs\Pages;

use App\Filament\Resources\CampusAccessLogs\CampusAccessLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCampusAccessLog extends CreateRecord
{
    protected static string $resource = CampusAccessLogResource::class;
}
