<?php

namespace App\Filament\Resources\CampusGroups\Pages;

use App\Filament\Resources\CampusGroups\CampusGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusGroup extends EditRecord
{
    protected static string $resource = CampusGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
