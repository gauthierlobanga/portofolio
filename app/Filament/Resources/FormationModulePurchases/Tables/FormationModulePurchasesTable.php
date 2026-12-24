<?php

namespace App\Filament\Resources\FormationModulePurchases\Tables;

use App\Actions\Formations\ChangeFormationModulePurchaseStatus;
use App\Models\FormationModulePurchase;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class FormationModulePurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('module.formation.title')
                    ->label(__('Formation'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('module.title')
                    ->label(__('Module'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(__('Apprenant'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('coupon.code')
                    ->label(__('Code promo'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('amount')
                    ->label(__('Montant'))
                    ->money(fn (FormationModulePurchase $record): string => $record->currency ?: 'USD')
                    ->sortable(),

                TextColumn::make('discount_amount')
                    ->label(__('Réduction'))
                    ->money(fn (FormationModulePurchase $record): string => $record->currency ?: 'USD')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('invoice_number')
                    ->label(__('Facture'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('payment_method')
                    ->label(__('Moyen de paiement'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('payment_reference')
                    ->label(__('Référence'))
                    ->placeholder(__('Non transmise'))
                    ->searchable(),

                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FormationModulePurchase::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        FormationModulePurchase::STATUS_PAID => 'success',
                        FormationModulePurchase::STATUS_REJECTED => 'danger',
                        FormationModulePurchase::STATUS_REFUNDED => 'gray',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('Reçu'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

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
                    ->options(FormationModulePurchase::statusOptions()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->label(__('Valider le paiement'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('Débloquer ce module ?'))
                    ->modalDescription(__('Confirmez que le paiement a été vérifié. Le contenu sera immédiatement accessible à l’apprenant.'))
                    ->visible(fn (FormationModulePurchase $record): bool => $record->status === FormationModulePurchase::STATUS_PENDING)
                    ->action(function (FormationModulePurchase $record, ChangeFormationModulePurchaseStatus $changeStatus): void {
                        try {
                            $changeStatus($record, FormationModulePurchase::STATUS_PAID);

                            Notification::make()
                                ->title(__('Paiement validé et module débloqué.'))
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label(__('Refuser'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (FormationModulePurchase $record): bool => $record->status === FormationModulePurchase::STATUS_PENDING)
                    ->action(function (FormationModulePurchase $record, ChangeFormationModulePurchaseStatus $changeStatus): void {
                        try {
                            $changeStatus($record, FormationModulePurchase::STATUS_REJECTED);

                            Notification::make()
                                ->title(__('Achat refusé.'))
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('refund')
                    ->label(__('Marquer comme remboursé'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('Confirmer le remboursement'))
                    ->modalDescription(__('Effectuez le remboursement via votre moyen de paiement, puis confirmez ici pour retirer l’accès au module.'))
                    ->visible(fn (FormationModulePurchase $record): bool => $record->status === FormationModulePurchase::STATUS_PAID)
                    ->action(function (FormationModulePurchase $record, ChangeFormationModulePurchaseStatus $changeStatus): void {
                        try {
                            $changeStatus($record, FormationModulePurchase::STATUS_REFUNDED);

                            Notification::make()
                                ->title(__('Achat marqué comme remboursé.'))
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->persistInSession()
            ->reorderableColumns()
            ->deferLoading();
    }
}
