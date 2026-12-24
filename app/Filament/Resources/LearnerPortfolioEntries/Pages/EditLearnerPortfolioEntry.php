<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Pages;

use App\Filament\Resources\LearnerPortfolioEntries\LearnerPortfolioEntryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearnerPortfolioEntry extends EditRecord
{
    protected static string $resource = LearnerPortfolioEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
