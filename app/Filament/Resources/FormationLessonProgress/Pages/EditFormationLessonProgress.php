<?php

namespace App\Filament\Resources\FormationLessonProgress\Pages;

use App\Filament\Resources\FormationLessonProgress\FormationLessonProgressResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationLessonProgress extends EditRecord
{
    protected static string $resource = FormationLessonProgressResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
