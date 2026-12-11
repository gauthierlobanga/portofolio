<?php

namespace App\Filament\Resources\CompetitionReviewRequests\Pages;

use App\Filament\Resources\CompetitionReviewRequests\CompetitionReviewRequestResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompetitionReviewRequest extends ViewRecord
{
    protected static string $resource = CompetitionReviewRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
