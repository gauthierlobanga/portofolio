<?php

namespace App\Filament\Resources\Assessments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('module.title')
                    ->label('Module')
                    ->searchable()
                    ->sortable()
                    ->tooltip(fn ($record) => $record->module?->description),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'quiz' => 'info',
                        'exam' => 'danger',
                        'admission' => 'warning',
                        'tp', 'td' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'exam' => 'Examen final',
                        'admission' => 'Admission',
                        'quiz' => 'Quiz',
                        'tp' => 'TP',
                        'td' => 'TD',
                        default => ucfirst($state),
                    }),

                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->counts('questions')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('attempts_limit')
                    ->label('Tentatives')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn (?int $state): string => ($state ?? 1).' max'),

                TextColumn::make('duration_minutes')
                    ->label('Durée')
                    ->numeric()
                    ->sortable()
                    ->placeholder('—')
                    ->formatStateUsing(fn (?int $state): string => $state ? $state.' min' : '—'),

                TextColumn::make('passing_score')
                    ->label('Score min.')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => $state.'%'),

                IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Mis à jour')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('module_id')
                    ->label('Module')
                    ->relationship('module', 'title')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('type')
                    ->label('Type')
                    ->options([
                        'exam' => 'Examen final',
                        'quiz' => 'Quiz',
                        'tp' => 'TP',
                        'td' => 'TD',
                        'admission' => 'Test d’admission',
                    ]),

                TernaryFilter::make('is_active')
                    ->label('Actif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
