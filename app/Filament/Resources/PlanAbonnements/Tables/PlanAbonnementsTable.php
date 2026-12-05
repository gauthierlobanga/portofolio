<?php

namespace App\Filament\Resources\PlanAbonnements\Tables;

use App\Models\PlanAbonnement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PlanAbonnementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Nom'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('billing_cycle')
                    ->label(__('Cycle'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PlanAbonnement::billingCycleOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === PlanAbonnement::CYCLE_YEARLY ? 'success' : 'info'),

                TextColumn::make('price')
                    ->label(__('Tarif'))
                    ->money(fn (PlanAbonnement $record): string => $record->currency ?: 'USD')
                    ->sortable(),

                IconColumn::make('is_featured')
                    ->label(__('Vedette'))
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label(__('Actif'))
                    ->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
