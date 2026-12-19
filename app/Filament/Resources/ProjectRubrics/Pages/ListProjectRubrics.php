<?php

namespace App\Filament\Resources\ProjectRubrics\Pages;

use App\Filament\Resources\ProjectRubrics\ProjectRubricResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectRubrics extends ListRecords
{
    protected static string $resource = ProjectRubricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
