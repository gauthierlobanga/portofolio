<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Pages;

use App\Filament\Resources\LearningQuestionBankItems\LearningQuestionBankItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningQuestionBankItems extends ListRecords
{
    protected static string $resource = LearningQuestionBankItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
