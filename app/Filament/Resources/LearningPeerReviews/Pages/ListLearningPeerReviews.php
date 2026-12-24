<?php

namespace App\Filament\Resources\LearningPeerReviews\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearningPeerReviews\LearningPeerReviewResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLearningPeerReviews extends ListCampusResourceRecords
{
    protected static string $resource = LearningPeerReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les évaluations'),
            'pending' => Tab::make('À publier')
                ->badge(LearningPeerReviewResource::getEloquentQuery()->whereNull('published_at')->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedClock)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('published_at')),
            'published' => Tab::make('Publiées')
                ->badge(LearningPeerReviewResource::getEloquentQuery()->whereNotNull('published_at')->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('published_at')),
        ];
    }
}
