<?php

namespace App\Filament\Resources\CareerOpportunities\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\CareerOpportunities\CareerOpportunityResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCareerOpportunities extends ListCampusResourceRecords
{
    protected static string $resource = CareerOpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $now = now();

        return [
            'all' => Tab::make('Toutes'),
            'active' => Tab::make('En cours')
                ->badge(CareerOpportunityResource::getEloquentQuery()
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now)
                    ->where(fn (Builder $query): Builder => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', $now))
                    ->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedBriefcase)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now)
                    ->where(fn (Builder $query): Builder => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', $now))),
            'scheduled' => Tab::make('Programmées')
                ->badge(CareerOpportunityResource::getEloquentQuery()->where('published_at', '>', $now)->count())
                ->badgeColor('info')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('published_at', '>', $now)),
            'draft' => Tab::make('Brouillons')
                ->badge(CareerOpportunityResource::getEloquentQuery()->whereNull('published_at')->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('published_at')),
            'expired' => Tab::make('Expirées')
                ->badge(CareerOpportunityResource::getEloquentQuery()
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now)
                    ->where('expires_at', '<', $now)
                    ->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedClock)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now)
                    ->where('expires_at', '<', $now)),
        ];
    }
}
