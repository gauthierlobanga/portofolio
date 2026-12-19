<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Pages;

use App\Filament\Resources\LearningQuestionBankItems\LearningQuestionBankItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningQuestionBankItem extends EditRecord
{
    protected static string $resource = LearningQuestionBankItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
