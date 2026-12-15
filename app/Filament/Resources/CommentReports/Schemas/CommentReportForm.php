<?php

namespace App\Filament\Resources\CommentReports\Schemas;

use App\Models\CommentReport;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CommentReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informations du signalement')
                    ->icon('heroicon-o-flag')
                    ->schema([
                        Placeholder::make('target_summary')
                            ->label('Contenu signalé')
                            ->content(fn (?CommentReport $record): string => $record ? "[{$record->reported_content_type}] {$record->reported_content}" : '—')
                            ->columnSpanFull()
                            ->visible(fn (?CommentReport $record): bool => $record !== null),

                        Select::make('comment_id')
                            ->relationship(
                                name: 'comment',
                                titleAttribute: 'content'
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->label('Commentaire lié (optionnel)')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => Str::limit($record->content ?? '', 50)),

                        Select::make('formation_question_id')
                            ->label('Question de formation liée')
                            ->relationship('question', 'question_text')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('formation_question_reply_id')
                            ->label('Réponse de formation liée')
                            ->relationship('reply', 'body')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->getOptionLabelFromRecordUsing(fn ($record): string => Str::limit(strip_tags($record->body ?? ''), 70)),

                        Select::make('community_post_id')
                            ->label('Publication communautaire liée')
                            ->relationship('communityPost', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('user_id')
                            ->relationship(
                                name: 'user',
                                titleAttribute: 'name'
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Signalé par')
                            ->selectablePlaceholder(false)
                            ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->name} ({$record->email})"),

                        Select::make('reason')
                            ->options([
                                'spam' => 'Spam',
                                'harassment' => 'Harcèlement',
                                'inappropriate' => 'Contenu inapproprié',
                                'violence' => 'Violence',
                                'hate_speech' => 'Discours haineux',
                                'personal_data' => 'Données personnelles',
                                'other' => 'Autre',
                            ])
                            ->required()
                            ->label('Raison du signalement')
                            ->native(false)
                            ->selectablePlaceholder(false),

                        Select::make('status')
                            ->options([
                                CommentReport::STATUS_PENDING => 'En attente',
                                CommentReport::STATUS_RESOLVED => 'Résolu',
                                CommentReport::STATUS_DISMISSED => 'Classé sans suite',
                            ])
                            ->required()
                            ->label('Statut')
                            ->default(CommentReport::STATUS_PENDING)
                            ->native(false),

                        Textarea::make('details')
                            ->label('Détails supplémentaires')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(1000),

                        Textarea::make('resolution_note')
                            ->label('Note de modération')
                            ->rows(2)
                            ->columnSpanFull()
                            ->maxLength(1000)
                            ->placeholder('Expliquez la décision prise par l’équipe de modération.'),

                        Select::make('moderated_by')
                            ->label('Modéré par')
                            ->relationship('moderator', 'name')
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('moderated_at')
                            ->label('Modéré le')
                            ->disabled()
                            ->dehydrated(false),
                    ])->columns(2),
            ]);
    }
}
