<?php

namespace App\Filament\Resources\CampusCohorts\Pages;

use App\Filament\Resources\CampusCohorts\CampusCohortResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusCohorts extends ListRecords
{
    protected static string $resource = CampusCohortResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
