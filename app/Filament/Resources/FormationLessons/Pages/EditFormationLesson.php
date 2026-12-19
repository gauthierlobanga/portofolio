<?php

namespace App\Filament\Resources\FormationLessons\Pages;

use App\Filament\Resources\FormationLessons\FormationLessonResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationLesson extends EditRecord
{
    protected static string $resource = FormationLessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
