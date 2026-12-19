<?php

namespace App\Filament\Resources\LearnerRepositoryConnections\Pages;

use App\Filament\Resources\LearnerRepositoryConnections\LearnerRepositoryConnectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearnerRepositoryConnections extends ListRecords
{
    protected static string $resource = LearnerRepositoryConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
