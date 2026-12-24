<?php

namespace App\Filament\Resources\FormationQuestions\Pages;

use App\Filament\Resources\FormationQuestions\FormationQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationQuestions extends ListRecords
{
    protected static string $resource = FormationQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
