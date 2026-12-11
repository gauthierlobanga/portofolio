<?php

namespace App\Filament\Resources\CompetitionRewardClaims\Pages;

use App\Filament\Resources\CompetitionRewardClaims\CompetitionRewardClaimResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompetitionRewardClaim extends EditRecord
{
    protected static string $resource = CompetitionRewardClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
