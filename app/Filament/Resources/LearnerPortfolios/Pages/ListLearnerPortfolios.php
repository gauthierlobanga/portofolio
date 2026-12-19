<?php

namespace App\Filament\Resources\LearnerPortfolios\Pages;

use App\Filament\Resources\LearnerPortfolios\LearnerPortfolioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearnerPortfolios extends ListRecords
{
    protected static string $resource = LearnerPortfolioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
