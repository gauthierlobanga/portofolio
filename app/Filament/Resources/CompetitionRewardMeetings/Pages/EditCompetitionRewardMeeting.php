<?php

namespace App\Filament\Resources\CompetitionRewardMeetings\Pages;

use App\Filament\Resources\CompetitionRewardMeetings\CompetitionRewardMeetingResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompetitionRewardMeeting extends EditRecord
{
    protected static string $resource = CompetitionRewardMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
