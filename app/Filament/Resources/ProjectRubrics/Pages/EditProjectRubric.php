<?php

namespace App\Filament\Resources\ProjectRubrics\Pages;

use App\Filament\Resources\ProjectRubrics\ProjectRubricResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectRubric extends EditRecord
{
    protected static string $resource = ProjectRubricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
