<?php

namespace App\Filament\Resources\CampusAcademicSessions\Pages;

use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusAcademicSession extends EditRecord
{
    protected static string $resource = CampusAcademicSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
