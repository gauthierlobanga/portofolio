<?php

namespace App\Filament\Resources\CampusMeetings\Pages;

use App\Filament\Resources\CampusMeetings\CampusMeetingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusMeeting extends ViewRecord
{
    protected static string $resource = CampusMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
