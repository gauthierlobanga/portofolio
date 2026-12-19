<?php

namespace App\Filament\Resources\LearnerRepositoryConnections\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearnerRepositoryConnections\LearnerRepositoryConnectionResource;
use Filament\Actions\CreateAction;

class ListLearnerRepositoryConnections extends ListCampusResourceRecords
{
    protected static string $resource = LearnerRepositoryConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
