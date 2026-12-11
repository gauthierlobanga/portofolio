<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews\Pages;

use App\Filament\Resources\UserProjectSubmissionReviews\UserProjectSubmissionReviewResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUserProjectSubmissionReview extends EditRecord
{
    protected static string $resource = UserProjectSubmissionReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
