<?php

namespace App\Filament\Resources\ExamRetakePurchases\Tables;

use App\Models\ExamRetakePurchase;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamRetakePurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Apprenant')->searchable(),
                TextColumn::make('assessment.title')->label('Examen')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('payment_reference')->label('Référence'),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('confirm')->label('Confirmer le paiement manuel')
                    ->requiresConfirmation()
                    ->visible(fn (ExamRetakePurchase $record): bool => $record->status === ExamRetakePurchase::PENDING && $record->payment_method === 'manual')
                    ->action(function (ExamRetakePurchase $record): void {
                        abort_unless(auth()->user()?->isAdmin(), 403);
                        $record->update(['status' => ExamRetakePurchase::PAID, 'paid_at' => now()]);
                    }),
                Action::make('reject')->label('Refuser le paiement manuel')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ExamRetakePurchase $record): bool => $record->status === ExamRetakePurchase::PENDING && $record->payment_method === 'manual')
                    ->action(function (ExamRetakePurchase $record): void {
                        abort_unless(auth()->user()?->isAdmin(), 403);
                        $record->cancelPending('rejected');
                    }),
            ]);
    }
}
