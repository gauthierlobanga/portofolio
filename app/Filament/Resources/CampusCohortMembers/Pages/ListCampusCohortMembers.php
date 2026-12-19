<?php

namespace App\Filament\Resources\CampusCohortMembers\Pages;

use App\Filament\Resources\CampusCohortMembers\CampusCohortMemberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusCohortMembers extends ListRecords
{
    protected static string $resource = CampusCohortMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
