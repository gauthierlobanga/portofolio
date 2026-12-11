<?php

namespace App\Filament\Resources\CampusMeetings\Pages;

use App\Filament\Resources\CampusMeetings\CampusMeetingResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusMeeting extends EditRecord
{
    protected static string $resource = CampusMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
