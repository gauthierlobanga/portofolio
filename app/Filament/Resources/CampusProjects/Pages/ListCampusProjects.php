<?php

namespace App\Filament\Resources\CampusProjects\Pages;

use App\Filament\Resources\CampusProjects\CampusProjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusProjects extends ListRecords
{
    protected static string $resource = CampusProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
