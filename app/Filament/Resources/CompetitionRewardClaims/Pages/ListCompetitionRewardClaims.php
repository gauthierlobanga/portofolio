<?php

namespace App\Filament\Resources\CompetitionRewardClaims\Pages;

use App\Filament\Resources\CompetitionRewardClaims\CompetitionRewardClaimResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompetitionRewardClaims extends ListRecords
{
    protected static string $resource = CompetitionRewardClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
