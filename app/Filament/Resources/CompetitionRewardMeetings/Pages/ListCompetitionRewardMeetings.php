<?php

namespace App\Filament\Resources\CompetitionRewardMeetings\Pages;

use App\Filament\Resources\CompetitionRewardMeetings\CompetitionRewardMeetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompetitionRewardMeetings extends ListRecords
{
    protected static string $resource = CompetitionRewardMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
