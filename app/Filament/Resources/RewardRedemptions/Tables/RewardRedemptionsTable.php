<?php

namespace App\Filament\Resources\RewardRedemptions\Tables;

use App\Models\RewardRedemption;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RewardRedemptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->persistInSession()
            ->paginated([10, 25, 50, 100])
            ->reorderableColumns()
            ->deferLoading()
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Utilisateur'))
                    ->searchable(),
                TextColumn::make('catalogItem.title')
                    ->label(__('Récompense'))
                    ->searchable(),
                TextColumn::make('points_spent')
                    ->label(__('Points dépensés'))
                    ->numeric()
                    ->sortable()
                    ->summarize(Sum::make()->label(__('Total des points demandés'))),
                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RewardRedemption::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        RewardRedemption::STATUS_FULFILLED => 'success',
                        RewardRedemption::STATUS_PENDING => 'warning',
                        RewardRedemption::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('code')
                    ->label(__('Code accordé'))
                    ->searchable(),
                TextColumn::make('grantedCoupon.name')
                    ->label(__('Coupon accordé'))
                    ->searchable(),
                TextColumn::make('grantedRegistration.id')
                    ->label(__('Inscription accordée'))
                    ->searchable(),
                TextColumn::make('grantedModulePurchase.id')
                    ->label(__('Module accordé'))
                    ->searchable(),
                TextColumn::make('grantedSubscription.id')
                    ->label(__('Abonnement accordé'))
                    ->searchable(),
                TextColumn::make('fulfilled_at')
                    ->label(__('Accordée le'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('Demandée le'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Statut'))
                    ->options(RewardRedemption::statusOptions()),
                SelectFilter::make('user')
                    ->label(__('Utilisateur'))
                    ->relationship('user', 'name')
                    ->searchable(),
                SelectFilter::make('catalogItem')
                    ->label(__('Récompense'))
                    ->relationship('catalogItem', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
