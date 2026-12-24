<?php

namespace App\Filament\Resources\AssessmentOptions\Pages;

use App\Filament\Resources\AssessmentOptions\AssessmentOptionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentOption extends EditRecord
{
    protected static string $resource = AssessmentOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
