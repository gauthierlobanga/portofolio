<?php

namespace App\Filament\Resources\CampusAcademicSessions\Pages;

use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusAcademicSessions extends ListRecords
{
    protected static string $resource = CampusAcademicSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
