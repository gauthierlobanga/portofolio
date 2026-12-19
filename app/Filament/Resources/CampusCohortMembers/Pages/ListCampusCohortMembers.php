<?php

namespace App\Filament\Resources\CampusCohortMembers\Pages;

use App\Filament\Resources\CampusCohortMembers\CampusCohortMemberResource;
use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusCohortMembers extends ListCampusResourceRecords
{
    protected static string $resource = CampusCohortMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les membres'),
            'active' => Tab::make('Actifs')
                ->badge(CampusCohortMemberResource::getEloquentQuery()->where('status', 'active')->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedUserGroup)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'active')),
            'inactive' => Tab::make('Autres statuts')
                ->badge(CampusCohortMemberResource::getEloquentQuery()->where('status', '!=', 'active')->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedUserMinus)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', '!=', 'active')),
        ];
    }
}
