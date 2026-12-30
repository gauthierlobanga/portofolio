<?php

namespace App\Filament\Resources\PaymentCoupons\Tables;

use App\Models\PaymentCoupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class PaymentCouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->persistInSession()
            ->paginated([10, 25, 50, 100])
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable()
                    ->copyable(),

                TextColumn::make('name')
                    ->label(__('Nom'))
                    ->searchable(),

                TextColumn::make('discount_value')
                    ->label(__('Remise'))
                    ->formatStateUsing(fn (mixed $state, PaymentCoupon $record): string => $record->discount_type === PaymentCoupon::TYPE_PERCENT
                        ? number_format((float) $state, 0).' %'
                        : Number::currency((float) $state, $record->currency ?: 'USD')),

                TextColumn::make('applies_to')
                    ->label(__('Cible'))
                    ->formatStateUsing(fn (string $state): string => PaymentCoupon::targetOptions()[$state] ?? $state),

                TextColumn::make('used_count')
                    ->label(__('Utilisations'))
                    ->formatStateUsing(fn (int $state, PaymentCoupon $record): string => $record->max_uses !== null
                        ? $state.' / '.$record->max_uses
                        : (string) $state),

                IconColumn::make('is_active')
                    ->label(__('Actif'))
                    ->boolean(),

                TextColumn::make('expires_at')
                    ->label(__('Expire le'))
                    ->dateTime('d/m/Y H:i')
                    ->badge()
                    ->color(fn (PaymentCoupon $record): string => $record->isExpired() ? 'danger' : 'success')
                    ->description(fn (PaymentCoupon $record): string => $record->isExpired()
                        ? __('Code expiré')
                        : __('Utilisable jusqu’à la date affichée'))
                    ->placeholder(__('Sans limite')),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label(__('Activation'))
                    ->options([
                        '1' => __('Actif'),
                        '0' => __('Inactif'),
                    ]),
                SelectFilter::make('discount_type')
                    ->label(__('Type de remise'))
                    ->options([
                        PaymentCoupon::TYPE_PERCENT => __('Pourcentage'),
                        PaymentCoupon::TYPE_FIXED => __('Montant fixe'),
                    ]),
                SelectFilter::make('applies_to')
                    ->label(__('Périmètre'))
                    ->options(PaymentCoupon::targetOptions()),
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
