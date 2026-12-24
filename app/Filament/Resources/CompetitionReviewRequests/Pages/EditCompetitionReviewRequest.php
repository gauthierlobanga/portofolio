<?php

namespace App\Filament\Resources\CompetitionReviewRequests\Pages;

use App\Filament\Resources\CompetitionReviewRequests\CompetitionReviewRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompetitionReviewRequest extends EditRecord
{
    protected static string $resource = CompetitionReviewRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
