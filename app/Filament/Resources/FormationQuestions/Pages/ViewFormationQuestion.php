<?php

namespace App\Filament\Resources\FormationQuestions\Pages;

use App\Filament\Resources\FormationQuestions\FormationQuestionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFormationQuestion extends ViewRecord
{
    protected static string $resource = FormationQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
