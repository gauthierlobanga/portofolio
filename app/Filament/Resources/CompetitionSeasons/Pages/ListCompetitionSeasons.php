<?php

namespace App\Filament\Resources\CompetitionSeasons\Pages;

use App\Filament\Resources\CompetitionSeasons\CompetitionSeasonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompetitionSeasons extends ListRecords
{
    protected static string $resource = CompetitionSeasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
