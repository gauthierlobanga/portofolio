<?php

namespace App\Filament\Resources\LearningQuestionBanks\Pages;

use App\Filament\Resources\LearningQuestionBanks\LearningQuestionBankResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningQuestionBank extends EditRecord
{
    protected static string $resource = LearningQuestionBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
