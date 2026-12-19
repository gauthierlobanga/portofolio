<?php

namespace App\Filament\Resources\CampusMeetingTasks\Pages;

use App\Filament\Resources\CampusMeetingTasks\CampusMeetingTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusMeetingTasks extends ListRecords
{
    protected static string $resource = CampusMeetingTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
