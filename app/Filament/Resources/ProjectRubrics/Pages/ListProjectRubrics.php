<?php

namespace App\Filament\Resources\ProjectRubrics\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\ProjectRubrics\ProjectRubricResource;
use Filament\Actions\CreateAction;

class ListProjectRubrics extends ListCampusResourceRecords
{
    protected static string $resource = ProjectRubricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
