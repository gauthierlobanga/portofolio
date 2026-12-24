<?php

namespace App\Filament\Resources\CodeSubmissions\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CodeSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Apprenant')
                    ->searchable(),
                TextColumn::make('assessment.title')
                    ->label('Évaluation')
                    ->searchable(),
                TextColumn::make('question.question_text')
                    ->label('Question')
                    ->limit(60),
                TextColumn::make('language')
                    ->searchable(),
                IconColumn::make('passed')
                    ->boolean(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('run_output')
                    ->label('Sortie')
                    ->limit(80)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('test_results')
                    ->label('Tests')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? (string) count($state).' résultat(s)' : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('judge0_token')
                    ->label('Envoyé au juge')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->judge0_token))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
