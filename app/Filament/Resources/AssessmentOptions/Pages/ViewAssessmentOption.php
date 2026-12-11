<?php

namespace App\Filament\Resources\AssessmentOptions\Pages;

use App\Filament\Resources\AssessmentOptions\AssessmentOptionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAssessmentOption extends ViewRecord
{
    protected static string $resource = AssessmentOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
