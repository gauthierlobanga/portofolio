<?php

namespace App\Filament\Resources\TrainerAvailabilities\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\TrainerAvailabilities\TrainerAvailabilityResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListTrainerAvailabilities extends ListCampusResourceRecords
{
    protected static string $resource = TrainerAvailabilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les créneaux'),
            'available' => Tab::make('Disponibles')
                ->badge(TrainerAvailabilityResource::getEloquentQuery()->where('is_available', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_available', true)),
            'unavailable' => Tab::make('Indisponibles')
                ->badge(TrainerAvailabilityResource::getEloquentQuery()->where('is_available', false)->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedXCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_available', false)),
        ];
    }
}
