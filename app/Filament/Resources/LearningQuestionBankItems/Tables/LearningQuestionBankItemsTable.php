<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

class LearningQuestionBankItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->persistInSession()
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bank.title')
                    ->label('Banque de questions')
                    ->searchable(),
                TextColumn::make('question.id')
                    ->label('Question')
                    ->searchable(),
                TextColumn::make('skill')
                    ->searchable(),
                TextColumn::make('difficulty')
                    ->badge()
                    ->color(fn (string $state): string => match (mb_strtolower($state)) {
                        'easy', 'beginner', 'facile', 'débutant' => 'success',
                        'medium', 'intermediate', 'moyen', 'intermédiaire' => 'warning',
                        'hard', 'advanced', 'difficile', 'avancé' => 'danger',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('weight')
                    ->numeric()
                    ->sortable(),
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
                //
            ])
            ->emptyStateHeading('Aucune question dans la banque')
            ->emptyStateDescription('Ajoutez des questions pour constituer un référentiel réutilisable.')
            ->emptyStateIcon('heroicon-o-question-mark-circle')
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
