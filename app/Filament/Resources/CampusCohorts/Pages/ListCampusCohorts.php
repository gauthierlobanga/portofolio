<?php

namespace App\Filament\Resources\CampusCohorts\Pages;

use App\Filament\Resources\CampusCohorts\CampusCohortResource;
use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusCohorts extends ListCampusResourceRecords
{
    protected static string $resource = CampusCohortResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes'),
            'active' => Tab::make('Actives')
                ->badge(CampusCohortResource::getEloquentQuery()->where('status', 'active')->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedUserGroup)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'active')),
            'draft' => Tab::make('Brouillons')
                ->badge(CampusCohortResource::getEloquentQuery()->where('status', 'draft')->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'draft')),
            'completed' => Tab::make('Terminées')
                ->badge(CampusCohortResource::getEloquentQuery()->where('status', 'completed')->count())
                ->badgeColor('info')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'completed')),
            'archived' => Tab::make('Archivées')
                ->badge(CampusCohortResource::getEloquentQuery()->where('status', 'archived')->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'archived')),
        ];
    }
}
