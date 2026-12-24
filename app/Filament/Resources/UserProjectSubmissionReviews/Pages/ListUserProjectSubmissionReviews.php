<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews\Pages;

use App\Filament\Resources\UserProjectSubmissionReviews\UserProjectSubmissionReviewResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUserProjectSubmissionReviews extends ListRecords
{
    protected static string $resource = UserProjectSubmissionReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
