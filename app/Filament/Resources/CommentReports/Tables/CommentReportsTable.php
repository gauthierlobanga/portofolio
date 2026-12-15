<?php

namespace App\Filament\Resources\CommentReports\Tables;

use App\Actions\Community\ModerateReportedContent;
use App\Models\CommentReport;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommentReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['comment', 'question', 'reply', 'communityPost', 'user', 'moderator']))
            ->columns([
                TextColumn::make('reported_content_type')
                    ->label('Type')
                    ->badge()
                    ->color('info')
                    ->state(fn (CommentReport $record): string => $record->reported_content_type),

                TextColumn::make('reported_content')
                    ->label('Contenu signalé')
                    ->state(fn (CommentReport $record): string => $record->reported_content)
                    ->limit(55)
                    ->tooltip(fn (CommentReport $record): string => $record->reported_content),

                TextColumn::make('user.name')
                    ->label('Signalé par')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-o-flag'),

                TextColumn::make('reason')
                    ->label('Raison')
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'spam' => 'warning',
                        'harassment', 'inappropriate', 'violence', 'hate_speech', 'personal_data' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CommentReport::STATUS_PENDING => 'warning',
                        CommentReport::STATUS_RESOLVED => 'success',
                        CommentReport::STATUS_DISMISSED => 'gray',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        CommentReport::STATUS_PENDING => 'heroicon-o-clock',
                        CommentReport::STATUS_RESOLVED => 'heroicon-o-check-circle',
                        CommentReport::STATUS_DISMISSED => 'heroicon-o-x-circle',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        CommentReport::STATUS_PENDING => 'En attente',
                        CommentReport::STATUS_RESOLVED => 'Résolu',
                        CommentReport::STATUS_DISMISSED => 'Classé sans suite',
                        default => ucfirst($state),
                    }),

                TextColumn::make('moderator.name')
                    ->label('Modérateur')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('moderated_at')
                    ->label('Modéré le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('question.question_text')
                    ->label('Question liée')
                    ->limit(45)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('reply.body')
                    ->label('Réponse liée')
                    ->limit(45)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('communityPost.title')
                    ->label('Publication liée')
                    ->limit(45)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('resolution_note')
                    ->label('Décision')
                    ->limit(35)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Signalé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        CommentReport::STATUS_PENDING => 'En attente',
                        CommentReport::STATUS_RESOLVED => 'Résolu',
                        CommentReport::STATUS_DISMISSED => 'Classé sans suite',
                    ]),

                SelectFilter::make('reason')
                    ->label('Raison')
                    ->options([
                        'spam' => 'Spam',
                        'harassment' => 'Harcèlement',
                        'inappropriate' => 'Contenu inapproprié',
                        'violence' => 'Violence',
                        'hate_speech' => 'Discours haineux',
                        'personal_data' => 'Données personnelles',
                        'other' => 'Autre',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-o-pencil'),

                Action::make('resolve')
                    ->label('Résoudre')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->schema([
                        Textarea::make('resolution_note')
                            ->label('Note interne / motif')
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->visible(fn (CommentReport $record): bool => $record->status === CommentReport::STATUS_PENDING)
                    ->action(function (array $data, CommentReport $record): void {
                        $moderator = auth()->user();
                        if ($moderator instanceof User) {
                            app(ModerateReportedContent::class)->resolve($record, $moderator, $data['resolution_note'] ?? null);
                            Notification::make()->title('Signalement résolu')->success()->send();
                        }
                    }),

                Action::make('dismiss')
                    ->label('Classer sans suite')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->schema([
                        Textarea::make('resolution_note')
                            ->label('Justification')
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->visible(fn (CommentReport $record): bool => $record->status === CommentReport::STATUS_PENDING)
                    ->action(function (array $data, CommentReport $record): void {
                        $moderator = auth()->user();
                        if ($moderator instanceof User) {
                            app(ModerateReportedContent::class)->dismiss($record, $moderator, $data['resolution_note'] ?? null);
                            Notification::make()->title('Signalement classé sans suite')->success()->send();
                        }
                    }),

                Action::make('hide_content')
                    ->label('Masquer / Supprimer le contenu')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->schema([
                        Textarea::make('resolution_note')
                            ->label('Motif de modération')
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->visible(fn (CommentReport $record): bool => ! $record->hasHiddenContent())
                    ->requiresConfirmation()
                    ->action(function (array $data, CommentReport $record): void {
                        $moderator = auth()->user();
                        if ($moderator instanceof User) {
                            app(ModerateReportedContent::class)->hideContent($record, $moderator, $data['resolution_note'] ?? null);
                            Notification::make()->title('Contenu masqué et signalement résolu')->success()->send();
                        }
                    }),

                Action::make('restore_content')
                    ->label('Rétablir le contenu')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn (CommentReport $record): bool => $record->hasHiddenContent())
                    ->requiresConfirmation()
                    ->action(function (CommentReport $record): void {
                        $moderator = auth()->user();
                        if ($moderator instanceof User) {
                            app(ModerateReportedContent::class)->restoreContent($record, $moderator, 'Contenu rétabli après réexamen.');
                            Notification::make()->title('Contenu rétabli')->success()->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
