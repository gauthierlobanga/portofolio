<?php

namespace App\Filament\Resources\AssessmentOptions\Pages;

use App\Filament\Resources\AssessmentOptions\AssessmentOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentOptions extends ListRecords
{
    protected static string $resource = AssessmentOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
