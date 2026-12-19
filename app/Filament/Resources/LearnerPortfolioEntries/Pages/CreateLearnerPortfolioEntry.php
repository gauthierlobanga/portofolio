<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Pages;

use App\Filament\Resources\LearnerPortfolioEntries\LearnerPortfolioEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLearnerPortfolioEntry extends CreateRecord
{
    protected static string $resource = LearnerPortfolioEntryResource::class;
}
