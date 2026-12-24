<?php

namespace App\Filament\Resources\PlatformAiRequests\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\PlatformAiRequests\PlatformAiRequestResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListPlatformAiRequests extends ListCampusResourceRecords
{
    protected static string $resource = PlatformAiRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les requêtes'),
            'pending' => Tab::make('À traiter')
                ->badge(PlatformAiRequestResource::getEloquentQuery()->whereIn('status', ['pending', 'human_review'])->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedClock)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', ['pending', 'human_review'])),
            'failed' => Tab::make('En échec')
                ->badge(PlatformAiRequestResource::getEloquentQuery()->where('status', 'failed')->count())
                ->badgeColor('danger')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'failed')),
        ];
    }
}
