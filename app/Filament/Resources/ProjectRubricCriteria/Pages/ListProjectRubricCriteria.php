<?php

namespace App\Filament\Resources\ProjectRubricCriteria\Pages;

use App\Filament\Resources\ProjectRubricCriteria\ProjectRubricCriterionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectRubricCriteria extends ListRecords
{
    protected static string $resource = ProjectRubricCriterionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
