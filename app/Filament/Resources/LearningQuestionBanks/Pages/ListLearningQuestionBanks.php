<?php

namespace App\Filament\Resources\LearningQuestionBanks\Pages;

use App\Filament\Resources\LearningQuestionBanks\LearningQuestionBankResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningQuestionBanks extends ListRecords
{
    protected static string $resource = LearningQuestionBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
