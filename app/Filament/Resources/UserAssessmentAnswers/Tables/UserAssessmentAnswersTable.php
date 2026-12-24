<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserAssessmentAnswersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('attempt.user.name')
                    ->label('Apprenant')
                    ->searchable(),
                TextColumn::make('question.question_text')
                    ->label('Question')
                    ->limit(60),
                TextColumn::make('justification_text')
                    ->label('Justification')
                    ->limit(80)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_correct')
                    ->boolean(),
                TextColumn::make('points_awarded')
                    ->numeric()
                    ->sortable(),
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
