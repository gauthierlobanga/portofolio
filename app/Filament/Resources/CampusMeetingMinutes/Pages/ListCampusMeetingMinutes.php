<?php

namespace App\Filament\Resources\CampusMeetingMinutes\Pages;

use App\Filament\Resources\CampusMeetingMinutes\CampusMeetingMinuteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusMeetingMinutes extends ListRecords
{
    protected static string $resource = CampusMeetingMinuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
