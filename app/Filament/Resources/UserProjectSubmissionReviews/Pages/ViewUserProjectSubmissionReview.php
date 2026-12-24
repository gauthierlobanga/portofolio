<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews\Pages;

use App\Filament\Resources\UserProjectSubmissionReviews\UserProjectSubmissionReviewResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUserProjectSubmissionReview extends ViewRecord
{
    protected static string $resource = UserProjectSubmissionReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
