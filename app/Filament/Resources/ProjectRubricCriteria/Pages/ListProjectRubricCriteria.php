<?php

namespace App\Filament\Resources\ProjectRubricCriteria\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\ProjectRubricCriteria\ProjectRubricCriterionResource;
use Filament\Actions\CreateAction;

class ListProjectRubricCriteria extends ListCampusResourceRecords
{
    protected static string $resource = ProjectRubricCriterionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
