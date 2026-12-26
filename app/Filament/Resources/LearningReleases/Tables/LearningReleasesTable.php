<?php

namespace App\Filament\Resources\LearningReleases\Tables;

use App\Models\LearningRelease;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LearningReleasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('version')
                    ->label('Version')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Nouveauté')
                    ->searchable()
                    ->limit(48),
                TextColumn::make('stage')
                    ->label('État')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => LearningRelease::STAGES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'stable', 'fix' => 'success',
                        'beta' => 'warning',
                        'alpha' => 'info',
                        'deprecated' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('rollout_percent')
                    ->label('Déploiement')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Publication')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Fin')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('publish')
                    ->label('Publier')
                    ->color('success')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalHeading('Publier cette nouveauté ?')
                    ->modalDescription('Confirmez seulement après la mise en production du code associé. Elle sera ensuite visible aux publics sélectionnés.')
                    ->action(fn (LearningRelease $record): bool => $record->update(['published_at' => now()]))
                    ->visible(fn (LearningRelease $record): bool => $record->published_at === null),
                Action::make('unpublish')
                    ->label('Remettre en brouillon')
                    ->color('gray')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->action(fn (LearningRelease $record): bool => $record->update(['published_at' => null]))
                    ->visible(fn (LearningRelease $record): bool => $record->published_at !== null),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
