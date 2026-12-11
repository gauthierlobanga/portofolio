<?php

namespace App\Filament\Resources\CampusGroups\Pages;

use App\Filament\Resources\CampusGroups\CampusGroupResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusGroup extends ViewRecord
{
    protected static string $resource = CampusGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
