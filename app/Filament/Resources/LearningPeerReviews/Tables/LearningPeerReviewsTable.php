<?php

namespace App\Filament\Resources\LearningPeerReviews\Tables;

use App\Models\UserProjectSubmission;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LearningPeerReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->persistInSession()
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['project', 'submission']))
            ->columns([
                TextColumn::make('reviewer.name')
                    ->searchable(),
                TextColumn::make('reviewedUser.name')
                    ->searchable(),
                TextColumn::make('project.title')
                    ->label('Projet')
                    ->searchable(),
                TextColumn::make('submission.status')
                    ->label('Soumission')
                    ->formatStateUsing(fn (?string $state): string => UserProjectSubmission::statusOptions()[$state] ?? (string) $state)
                    ->placeholder('—'),
                TextColumn::make('score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->dateTime()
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
            ->emptyStateHeading('Aucune évaluation entre pairs')
            ->emptyStateDescription('Les retours pédagogiques échangés entre apprenants apparaîtront ici.')
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right')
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
