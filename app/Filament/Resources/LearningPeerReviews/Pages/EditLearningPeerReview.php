<?php

namespace App\Filament\Resources\LearningPeerReviews\Pages;

use App\Filament\Resources\LearningPeerReviews\LearningPeerReviewResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningPeerReview extends EditRecord
{
    protected static string $resource = LearningPeerReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
