<?php

namespace App\Filament\Resources\LearningCredentials\Pages;

use App\Filament\Resources\LearningCredentials\LearningCredentialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningCredentials extends ListRecords
{
    protected static string $resource = LearningCredentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
