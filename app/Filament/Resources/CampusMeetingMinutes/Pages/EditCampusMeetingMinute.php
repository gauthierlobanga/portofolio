<?php

namespace App\Filament\Resources\CampusMeetingMinutes\Pages;

use App\Filament\Resources\CampusMeetingMinutes\CampusMeetingMinuteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusMeetingMinute extends EditRecord
{
    protected static string $resource = CampusMeetingMinuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
