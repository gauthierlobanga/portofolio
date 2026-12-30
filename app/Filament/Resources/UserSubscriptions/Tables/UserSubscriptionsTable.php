<?php

namespace App\Filament\Resources\UserSubscriptions\Tables;

use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Models\UserSubscription;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UserSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(__('Facture'))
                    ->searchable()
                    ->copyable(),

                TextColumn::make('user.name')
                    ->label(__('Apprenant'))
                    ->searchable(),

                TextColumn::make('plan.name')
                    ->label(__('Plan')),

                TextColumn::make('payment_provider')
                    ->label(__('Canal'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state, UserSubscription $record): string => strtoupper((string) ($state ?: $record->payment_method))),

                TextColumn::make('payment_reference')
                    ->label(__('Référence'))
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('coupon.code')
                    ->label(__('Code promo'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('amount')
                    ->label(__('Montant'))
                    ->money(fn (UserSubscription $record): string => $record->currency ?: 'USD'),

                TextColumn::make('discount_amount')
                    ->label(__('Réduction'))
                    ->money(fn (UserSubscription $record): string => $record->currency ?: 'USD')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => UserSubscription::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        UserSubscription::STATUS_ACTIVE => 'success',
                        UserSubscription::STATUS_PENDING => 'warning',
                        UserSubscription::STATUS_REJECTED, UserSubscription::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('ends_at')
                    ->label(__('Expire le'))
                    ->date('d/m/Y')
                    ->placeholder('—'),

                TextColumn::make('approved_at')
                    ->label(__('Validé le'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Statut'))
                    ->options(UserSubscription::statusOptions()),
                SelectFilter::make('user')
                    ->label(__('Apprenant'))
                    ->relationship('user', 'name')
                    ->searchable(),
                SelectFilter::make('plan')
                    ->label(__('Plan'))
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('payment_method')
                    ->label(__('Mode de paiement'))
                    ->options([
                        UserSubscription::METHOD_MOBILE_MONEY => __('Mobile Money'),
                        UserSubscription::METHOD_BANK_TRANSFER => __('Virement bancaire'),
                        UserSubscription::METHOD_STRIPE => 'Stripe',
                        UserSubscription::METHOD_POINTS => __('Points'),
                    ]),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label(__('Activer'))
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (UserSubscription $record): bool => $record->status !== UserSubscription::STATUS_ACTIVE)
                    ->action(fn (UserSubscription $record) => app(ActivateUserSubscription::class)($record, UserSubscription::STATUS_ACTIVE)),

                Action::make('reject')
                    ->label(__('Refuser'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (UserSubscription $record): bool => $record->status === UserSubscription::STATUS_PENDING)
                    ->action(fn (UserSubscription $record) => app(ActivateUserSubscription::class)($record, UserSubscription::STATUS_REJECTED)),

                EditAction::make(),
            ])
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->persistInSession()
            ->reorderableColumns()
            ->deferLoading();
    }
}
