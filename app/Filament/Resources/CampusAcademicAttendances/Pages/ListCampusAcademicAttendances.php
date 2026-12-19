<?php

namespace App\Filament\Resources\CampusAcademicAttendances\Pages;

use App\Filament\Resources\CampusAcademicAttendances\CampusAcademicAttendanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusAcademicAttendances extends ListRecords
{
    protected static string $resource = CampusAcademicAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
