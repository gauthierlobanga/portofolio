<?php

namespace App\Filament\Resources\Announcements\RelationManagers;

use App\Models\AnnouncementRegistrationLink;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationLinksRelationManager extends RelationManager
{
    protected static string $relationship = 'registrationLinks';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('status')
                    ->label(__('État du lien'))
                    ->state(fn (AnnouncementRegistrationLink $record): string => $record->statusLabel())
                    ->badge()
                    ->color(fn (AnnouncementRegistrationLink $record): string => match ($record->statusLabel()) {
                        'Actif' => 'success',
                        'Expiré' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label(__('Créé le'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label(__('Expire le'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('used_at')
                    ->label(__('Utilisé le'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder(__('Non utilisé'))
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label(__('Révoquer le lien'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('Révoquer ce lien d’accès ?'))
                    ->modalDescription(__('Le lien cessera immédiatement de fonctionner.'))
                    ->visible(fn (AnnouncementRegistrationLink $record): bool => $record->canBeRevoked())
                    ->action(function (AnnouncementRegistrationLink $record): void {
                        $record->delete();

                        Notification::make()
                            ->title(__('Le lien d’accès a été révoqué.'))
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('Aucun lien d’inscription'))
            ->emptyStateDescription(__('Les liens privés générés pour cette annonce apparaîtront ici.'));
    }
}
