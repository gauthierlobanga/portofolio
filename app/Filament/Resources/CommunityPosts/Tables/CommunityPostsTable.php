<?php

namespace App\Filament\Resources\CommunityPosts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CommunityPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('formation.title')
                    ->searchable(),
                TextColumn::make('campusGroup.name')
                    ->label('Groupe Campus')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('category')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('poll_question')
                    ->label('Sondage')
                    ->limit(70)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('poll_options')
                    ->label('Choix')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(' · ', $state) : (string) $state)
                    ->limit(80)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('solutionComment.excerpt')
                    ->label('Réponse retenue')
                    ->limit(70)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_pinned')
                    ->label('Épinglé')
                    ->boolean(),
                IconColumn::make('is_solved')
                    ->label('Résolu')
                    ->boolean(),
                IconColumn::make('is_locked')
                    ->label('Verrouillé')
                    ->boolean(),
                TextColumn::make('likes_count')
                    ->label('J’aime')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('views_count')
                    ->label('Vues')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('comments_count')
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
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
