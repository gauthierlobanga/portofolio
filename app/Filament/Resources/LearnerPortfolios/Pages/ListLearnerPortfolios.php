<?php

namespace App\Filament\Resources\LearnerPortfolios\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearnerPortfolios\LearnerPortfolioResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLearnerPortfolios extends ListCampusResourceRecords
{
    protected static string $resource = LearnerPortfolioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les portfolios'),
            'public' => Tab::make('Publics')
                ->badge(LearnerPortfolioResource::getEloquentQuery()->where('is_public', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_public', true)),
            'private' => Tab::make('Privés')
                ->badge(LearnerPortfolioResource::getEloquentQuery()->where('is_public', false)->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedLockClosed)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_public', false)),
        ];
    }
}
