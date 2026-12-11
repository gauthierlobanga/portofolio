<?php

namespace App\Filament\Resources\CampusProjects\Pages;

use App\Filament\Resources\CampusProjects\CampusProjectResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusProject extends ViewRecord
{
    protected static string $resource = CampusProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
