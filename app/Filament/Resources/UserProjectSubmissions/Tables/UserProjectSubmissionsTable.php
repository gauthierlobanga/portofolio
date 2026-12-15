<?php

namespace App\Filament\Resources\UserProjectSubmissions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserProjectSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Utilisateur')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('project.title')
                    ->label('Projet')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'submitted',
                        'success' => 'graded',
                        'danger' => 'rejected',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En attente',
                        'submitted' => 'Soumis',
                        'graded' => 'Noté',
                        'rejected' => 'Rejeté',
                        default => $state,
                    }),

                TextColumn::make('grade')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('attempt_number')
                    ->label('Tentative')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('source_code')
                    ->label('Code remis')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Fourni' : '—')
                    ->badge()
                    ->color(fn (?string $state): string => filled($state) ? 'success' : 'gray')
                    ->toggleable(),

                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->persistInSession()
            ->reorderableColumns()
            ->deferLoading();
    }
}
