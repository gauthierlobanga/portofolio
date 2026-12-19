<?php

namespace App\Filament\Resources\CampusInstitutions\Pages;

use App\Filament\Resources\CampusInstitutions\CampusInstitutionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusInstitutions extends ListRecords
{
    protected static string $resource = CampusInstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
