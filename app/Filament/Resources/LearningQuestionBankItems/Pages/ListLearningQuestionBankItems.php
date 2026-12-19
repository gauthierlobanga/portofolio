<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearningQuestionBankItems\LearningQuestionBankItemResource;
use Filament\Actions\CreateAction;

class ListLearningQuestionBankItems extends ListCampusResourceRecords
{
    protected static string $resource = LearningQuestionBankItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
