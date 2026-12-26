<?php

namespace App\Filament\Resources\LearningReleases\Pages;

use App\Filament\Resources\LearningReleases\LearningReleaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningReleases extends ListRecords
{
    protected static string $resource = LearningReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
