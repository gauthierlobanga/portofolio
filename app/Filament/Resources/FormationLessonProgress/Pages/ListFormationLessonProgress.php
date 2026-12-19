<?php

namespace App\Filament\Resources\FormationLessonProgress\Pages;

use App\Filament\Resources\FormationLessonProgress\FormationLessonProgressResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationLessonProgress extends ListRecords
{
    protected static string $resource = FormationLessonProgressResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
