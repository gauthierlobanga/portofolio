<?php

namespace App\Filament\Resources\CompetitionSeasons\Pages;

use App\Filament\Resources\CompetitionSeasons\CompetitionSeasonResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompetitionSeason extends EditRecord
{
    protected static string $resource = CompetitionSeasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
