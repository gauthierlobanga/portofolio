<?php

namespace App\Filament\Resources\ProjectRubricCriteria\Pages;

use App\Filament\Resources\ProjectRubricCriteria\ProjectRubricCriterionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectRubricCriterion extends EditRecord
{
    protected static string $resource = ProjectRubricCriterionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
