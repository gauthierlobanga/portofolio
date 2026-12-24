<?php

namespace App\Filament\Resources\UserAssessmentAttempts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UserAssessmentAttemptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('user.name')
                    ->label('Candidat / Apprenant')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assessment.title')
                    ->label('Évaluation')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('competitionAnnouncement.title')
                    ->label('Concours')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assessment.type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'admission' => 'warning',
                        'exam' => 'danger',
                        'quiz' => 'info',
                        'tp', 'td' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'admission' => 'Admission',
                        'exam' => 'Examen',
                        'quiz' => 'Quiz',
                        'tp' => 'TP',
                        'td' => 'TD',
                        default => '—',
                    }),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'graded' => 'success',
                        'completed' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'graded' => 'Corrigé',
                        'completed' => 'Soumis',
                        default => 'En cours',
                    }),
                TextColumn::make('started_at')
                    ->label('Démarré')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label('Soumis le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('last_activity_at')
                    ->label('Dernière activité')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('score')
                    ->label('Score')
                    ->numeric(decimalPlaces: 1)
                    ->suffix('%')
                    ->sortable(),
                IconColumn::make('passed')
                    ->label('Validé')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'started' => 'En cours',
                        'completed' => 'Soumis (à corriger)',
                        'graded' => 'Corrigé',
                    ]),
                SelectFilter::make('assessment_type')
                    ->label('Type d’évaluation')
                    ->options([
                        'admission' => 'Test d’admission',
                        'exam' => 'Examen final',
                        'quiz' => 'Quiz',
                        'tp' => 'TP',
                        'td' => 'TD',
                    ])
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('assessment', fn ($q) => $q->where('type', $data['value']))
                        : $query),
            ])
            ->defaultSort('created_at', 'desc')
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
