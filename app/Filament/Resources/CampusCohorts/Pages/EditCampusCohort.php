<?php

namespace App\Filament\Resources\CampusCohorts\Pages;

use App\Filament\Resources\CampusCohorts\CampusCohortResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusCohort extends EditRecord
{
    protected static string $resource = CampusCohortResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
