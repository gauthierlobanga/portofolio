<?php

namespace App\Filament\Resources\RewardCatalogItems\Tables;

use App\Models\RewardCatalogItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RewardCatalogItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->columns([
                ImageColumn::make('media')
                    ->label(__('Image'))
                    ->getStateUsing(fn (RewardCatalogItem $record): ?string => $record->media?->getUrl())
                    ->square()
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(__('Récompense'))
                    ->searchable(),

                TextColumn::make('reward_type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RewardCatalogItem::typeOptions()[$state] ?? $state),

                TextColumn::make('points_cost')
                    ->label(__('Points'))
                    ->numeric()
                    ->suffix(' pts')
                    ->sortable(),

                TextColumn::make('redeemed_count')
                    ->label(__('Échanges'))
                    ->numeric(),

                IconColumn::make('is_active')
                    ->label(__('Actif'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('reward_type')
                    ->label(__('Type'))
                    ->options(RewardCatalogItem::typeOptions()),
                SelectFilter::make('is_active')
                    ->label(__('Disponibilité'))
                    ->options([
                        '1' => __('Disponible'),
                        '0' => __('Masquée'),
                    ]),
                Filter::make('out_of_stock')
                    ->label(__('En rupture de stock'))
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('stock_limit')
                        ->whereColumn('redeemed_count', '>=', 'stock_limit')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
