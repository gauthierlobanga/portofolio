<?php

namespace App\Filament\Resources\Announcements\RelationManagers;

use App\Models\AnnouncementRegistrationLink;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegistrationLinksRelationManager extends RelationManager
{
    protected static string $relationship = 'registrationLinks';

    protected static ?string $title = 'Liens d’accès générés';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label(__('État du lien'))
                    ->state(fn (AnnouncementRegistrationLink $record): string => $record->statusLabel())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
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
            ->filters([
                TernaryFilter::make('used_at')
                    ->label(__('Utilisation'))
                    ->placeholder(__('Tous les liens'))
                    ->trueLabel(__('Utilisés'))
                    ->falseLabel(__('Non utilisés'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('used_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('used_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                TernaryFilter::make('expired')
                    ->label(__('Expiration'))
                    ->placeholder(__('Tous les états'))
                    ->trueLabel(__('Expirés'))
                    ->falseLabel(__('Valides'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('expires_at', '<=', now()),
                        false: fn (Builder $query): Builder => $query->where('expires_at', '>', now()),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label(__('Révoquer le lien'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('Révoquer ce lien d’accès ?'))
                    ->modalDescription(__('Le lien cessera immédiatement de fonctionner.'))
                    ->visible(fn (AnnouncementRegistrationLink $record): bool => $record->canBeRevoked())
                    ->action(function (AnnouncementRegistrationLink $record): void {
                        $record->update(['expires_at' => now()]);

                        Notification::make()
                            ->title(__('Lien révoqué.'))
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
