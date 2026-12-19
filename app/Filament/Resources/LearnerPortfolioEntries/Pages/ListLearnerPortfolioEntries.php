<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Pages;

use App\Filament\Resources\LearnerPortfolioEntries\LearnerPortfolioEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearnerPortfolioEntries extends ListRecords
{
    protected static string $resource = LearnerPortfolioEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
