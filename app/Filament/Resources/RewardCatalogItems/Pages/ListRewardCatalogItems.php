<?php

namespace App\Filament\Resources\RewardCatalogItems\Pages;

use App\Filament\Resources\RewardCatalogItems\RewardCatalogItemResource;
use App\Models\RewardCatalogItem;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRewardCatalogItems extends ListRecords
{
    protected static string $resource = RewardCatalogItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'available' => Tab::make('Disponibles')
                ->badge(fn (): int => RewardCatalogItem::available()->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('is_active', true)
                    ->where(function (Builder $stock): void {
                        $stock->whereNull('stock_limit')
                            ->orWhereColumn('redeemed_count', '<', 'stock_limit');
                    }))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->badge(fn (): int => RewardCatalogItem::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'out_of_stock' => Tab::make('En rupture')
                ->badge(fn (): int => RewardCatalogItem::query()
                    ->where('is_active', true)
                    ->whereNotNull('stock_limit')
                    ->whereColumn('redeemed_count', '>=', 'stock_limit')
                    ->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('is_active', true)
                    ->whereNotNull('stock_limit')
                    ->whereColumn('redeemed_count', '>=', 'stock_limit'))
                ->excludeQueryWhenResolvingRecord(),
            'inactive' => Tab::make('Masquées')
                ->badge(fn (): int => RewardCatalogItem::query()->where('is_active', false)->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'available';
    }
}
