<?php

namespace App\Filament\Resources\RewardCatalogItems\RelationManagers;

use App\Filament\Resources\RewardRedemptions\RewardRedemptionResource;
use App\Models\RewardRedemption;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RedemptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'redemptions';

    public function form(Schema $schema): Schema
    {
        return RewardRedemptionResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->recordTitleAttribute('status')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Utilisateur'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RewardRedemption::statusOptions()[$state] ?? $state),
                TextColumn::make('points_spent')
                    ->label(__('Points dépensés'))
                    ->numeric()
                    ->suffix(' pts'),
                TextColumn::make('fulfilled_at')
                    ->label(__('Accordée le'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Statut'))
                    ->options(RewardRedemption::statusOptions()),
            ]);
    }
}
