<?php

namespace App\Filament\Resources\CompetitionRewardClaims\Pages;

use App\Filament\Resources\CompetitionRewardClaims\CompetitionRewardClaimResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompetitionRewardClaim extends ViewRecord
{
    protected static string $resource = CompetitionRewardClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
