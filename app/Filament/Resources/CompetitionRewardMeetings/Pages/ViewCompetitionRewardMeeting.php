<?php

namespace App\Filament\Resources\CompetitionRewardMeetings\Pages;

use App\Filament\Resources\CompetitionRewardMeetings\CompetitionRewardMeetingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompetitionRewardMeeting extends ViewRecord
{
    protected static string $resource = CompetitionRewardMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
