<?php

namespace App\Filament\Resources\CampusProjects\Pages;

use App\Filament\Resources\CampusProjects\CampusProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusProject extends EditRecord
{
    protected static string $resource = CampusProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
