<?php

namespace App\Filament\Resources\CampusGroups\Pages;

use App\Filament\Resources\CampusGroups\CampusGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusGroups extends ListRecords
{
    protected static string $resource = CampusGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
