<?php

namespace App\Filament\Resources\FormationQuestions\Pages;

use App\Filament\Resources\FormationQuestions\FormationQuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationQuestion extends EditRecord
{
    protected static string $resource = FormationQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
