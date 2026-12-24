<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Pages;

use App\Filament\Resources\UserAssessmentAnswers\UserAssessmentAnswerResource;
use Filament\Resources\Pages\ViewRecord;

class ViewUserAssessmentAnswer extends ViewRecord
{
    protected static string $resource = UserAssessmentAnswerResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
