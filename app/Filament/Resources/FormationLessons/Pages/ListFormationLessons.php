<?php

namespace App\Filament\Resources\FormationLessons\Pages;

use App\Filament\Resources\FormationLessons\FormationLessonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationLessons extends ListRecords
{
    protected static string $resource = FormationLessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
