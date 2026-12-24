<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearnerPortfolioEntries\LearnerPortfolioEntryResource;
use Filament\Actions\CreateAction;

class ListLearnerPortfolioEntries extends ListCampusResourceRecords
{
    protected static string $resource = LearnerPortfolioEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
