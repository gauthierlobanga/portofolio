<?php

namespace App\Filament\Resources\CampusAcademicSessions\Pages;

use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusAcademicSessions extends ListCampusResourceRecords
{
    protected static string $resource = CampusAcademicSessionResource::class;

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
            'all' => Tab::make('Toutes les séances'),
            'upcoming' => Tab::make('À venir')
                ->badge(CampusAcademicSessionResource::getEloquentQuery()->where('starts_at', '>=', $now)->count())
                ->badgeColor('primary')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('starts_at', '>=', $now)),
            'ongoing' => Tab::make('En cours')
                ->badge(CampusAcademicSessionResource::getEloquentQuery()
                    ->where('starts_at', '<', $now)
                    ->where('ends_at', '>=', $now)
                    ->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedPlayCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('starts_at', '<', $now)
                    ->where('ends_at', '>=', $now)),
            'past' => Tab::make('Terminées')
                ->badge(CampusAcademicSessionResource::getEloquentQuery()->where('ends_at', '<', $now)->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('ends_at', '<', $now)),
        ];
    }
}
