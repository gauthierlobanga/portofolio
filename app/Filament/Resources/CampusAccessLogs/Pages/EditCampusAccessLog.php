<?php

namespace App\Filament\Resources\CampusAccessLogs\Pages;

use App\Filament\Resources\CampusAccessLogs\CampusAccessLogResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusAccessLog extends EditRecord
{
    protected static string $resource = CampusAccessLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
