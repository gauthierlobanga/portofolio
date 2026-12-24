<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Pages;

use App\Filament\Resources\UserAssessmentAnswers\UserAssessmentAnswerResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUserAssessmentAnswer extends EditRecord
{
    protected static string $resource = UserAssessmentAnswerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
