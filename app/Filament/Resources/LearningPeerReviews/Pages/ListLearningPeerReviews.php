<?php

namespace App\Filament\Resources\LearningPeerReviews\Pages;

use App\Filament\Resources\LearningPeerReviews\LearningPeerReviewResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningPeerReviews extends ListRecords
{
    protected static string $resource = LearningPeerReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
