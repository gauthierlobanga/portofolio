<?php

namespace App\Filament\Resources\Announcements\RelationManagers;

use App\Actions\Announcements\ConfirmAnnouncementRegistrationPayment;
use App\Filament\Resources\AnnouncementRegistrations\Actions\AnnouncementRegistrationAttendanceActions;
use App\Models\AnnouncementRegistration;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Inscriptions';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('Participant'))
                    ->searchable(),
                TextColumn::make('participant_type')
                    ->label(__('Profil'))
                    ->formatStateUsing(fn (string $state): string => AnnouncementRegistration::participantTypes()[$state] ?? $state),
                TextColumn::make('phone')
                    ->label(__('Téléphone / WhatsApp'))
                    ->placeholder(__('Non renseigné')),
                TextColumn::make('amount')
                    ->label(__('Montant'))
                    ->money(fn (AnnouncementRegistration $record): string => $record->currency)
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->label(__('Paiement'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        AnnouncementRegistration::PAYMENT_PAID,
                        AnnouncementRegistration::PAYMENT_FREE => 'success',
                        default => 'warning',
                    }),
                TextColumn::make('attendance_status')
                    ->label(__('Présence'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AnnouncementRegistration::attendanceStatuses()[$state] ?? $state),
                TextColumn::make('payment_reference')
                    ->label(__('Référence'))
                    ->placeholder(__('Non transmise')),
                TextColumn::make('created_at')
                    ->label(__('Inscription'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label(__('Paiement confirmé'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder(__('En attente')),
            ])
            ->recordActions([
                Action::make('confirm_payment')
                    ->label(__('Confirmer le paiement et ouvrir l’accès'))
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('Confirmer le paiement ?'))
                    ->modalDescription(__('Après confirmation, le participant pourra ouvrir le lien d’accès associé à cette annonce.'))
                    ->visible(fn (AnnouncementRegistration $record): bool => $record->needsPaymentConfirmation())
                    ->action(function (AnnouncementRegistration $record, ConfirmAnnouncementRegistrationPayment $confirmPayment): void {
                        if (! $confirmPayment($record)) {
                            Notification::make()
                                ->title(__('Le paiement est déjà confirmé ou ne peut plus être confirmé.'))
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('Paiement confirmé et accès envoyé.'))
                            ->success()
                            ->send();
                    }),
                ...AnnouncementRegistrationAttendanceActions::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
