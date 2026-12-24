<?php

namespace App\Filament\Resources\CampusMeetings\Pages;

use App\Filament\Resources\CampusMeetings\CampusMeetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusMeetings extends ListRecords
{
    protected static string $resource = CampusMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
