<?php

namespace App\Filament\Resources\CareerOpportunityApplications\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\CareerOpportunityApplications\CareerOpportunityApplicationResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCareerOpportunityApplications extends ListCampusResourceRecords
{
    protected static string $resource = CareerOpportunityApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les candidatures'),
            'new' => Tab::make('À examiner')
                ->badge(CareerOpportunityApplicationResource::getEloquentQuery()->where('status', 'applied')->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'applied')),
        ];
    }
}
