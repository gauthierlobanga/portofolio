<?php

namespace App\Filament\Resources\RewardCatalogItems\Tables;

use App\Models\RewardCatalogItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RewardCatalogItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(RewardCatalogItem::query()->with('media'))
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
