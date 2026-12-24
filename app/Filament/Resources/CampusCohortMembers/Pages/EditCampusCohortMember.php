<?php

namespace App\Filament\Resources\CampusCohortMembers\Pages;

use App\Filament\Resources\CampusCohortMembers\CampusCohortMemberResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusCohortMember extends EditRecord
{
    protected static string $resource = CampusCohortMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
