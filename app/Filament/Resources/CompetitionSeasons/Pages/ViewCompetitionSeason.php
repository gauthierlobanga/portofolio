<?php

namespace App\Filament\Resources\CompetitionSeasons\Pages;

use App\Filament\Resources\CompetitionSeasons\CompetitionSeasonResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompetitionSeason extends ViewRecord
{
    protected static string $resource = CompetitionSeasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
