<?php

namespace App\Filament\Resources\CompetitionReviewRequests\Pages;

use App\Filament\Resources\CompetitionReviewRequests\CompetitionReviewRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompetitionReviewRequests extends ListRecords
{
    protected static string $resource = CompetitionReviewRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
