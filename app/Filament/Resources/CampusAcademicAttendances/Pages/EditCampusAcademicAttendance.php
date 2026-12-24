<?php

namespace App\Filament\Resources\CampusAcademicAttendances\Pages;

use App\Filament\Resources\CampusAcademicAttendances\CampusAcademicAttendanceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusAcademicAttendance extends EditRecord
{
    protected static string $resource = CampusAcademicAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
