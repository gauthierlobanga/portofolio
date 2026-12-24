<?php

namespace App\Filament\Resources\LearnerPortfolios\Pages;

use App\Filament\Resources\LearnerPortfolios\LearnerPortfolioResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearnerPortfolio extends EditRecord
{
    protected static string $resource = LearnerPortfolioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
