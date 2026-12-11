<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Pages;

use App\Filament\Resources\UserAssessmentAnswers\UserAssessmentAnswerResource;
use Filament\Resources\Pages\ListRecords;

class ListUserAssessmentAnswers extends ListRecords
{
    protected static string $resource = UserAssessmentAnswerResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
