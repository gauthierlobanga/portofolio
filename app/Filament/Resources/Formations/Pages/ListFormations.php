<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Filament\Resources\Formations\FormationResource;
use App\Models\Formation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFormations extends ListRecords
{
    protected static string $resource = FormationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Actives')
                ->icon('heroicon-o-academic-cap')
                ->badge(fn (): int => Formation::query()->where('is_active', true)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => Formation::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'planned' => Tab::make('Planifiées')
                ->icon('heroicon-o-calendar-days')
                ->badge(fn (): int => Formation::query()->where('status', 'planned')->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'planned'))
                ->excludeQueryWhenResolvingRecord(),
            'ongoing' => Tab::make('En cours')
                ->icon('heroicon-o-play-circle')
                ->badge(fn (): int => Formation::query()->where('status', 'ongoing')->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'ongoing'))
                ->excludeQueryWhenResolvingRecord(),
            'completed' => Tab::make('Terminées')
                ->icon('heroicon-o-check-circle')
                ->badge(fn (): int => Formation::query()->where('status', 'completed')->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'completed'))
                ->excludeQueryWhenResolvingRecord(),
            'inactive' => Tab::make('Désactivées')
                ->icon('heroicon-o-eye-slash')
                ->badge(fn (): int => Formation::query()->where('is_active', false)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
