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
