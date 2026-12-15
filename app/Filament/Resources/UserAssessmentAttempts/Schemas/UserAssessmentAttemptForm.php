<?php

namespace App\Filament\Resources\UserAssessmentAttempts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserAssessmentAttemptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informations de la tentative')
                    ->columns(3)
                    ->schema([
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->disabled(),
                        Select::make('assessment_id')
                            ->relationship('assessment', 'title')
                            ->disabled(),
                        Select::make('competition_announcement_id')
                            ->label('Concours associé')
                            ->relationship('competitionAnnouncement', 'title')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('status')
                            ->options([
                                'started' => 'En cours',
                                'completed' => 'Soumis',
                                'graded' => 'Corrigé',
                            ])
                            ->required(),
                        TextInput::make('score')
                            ->numeric()
                            ->disabled(),
                        Toggle::make('passed')
                            ->disabled(),
                        Textarea::make('feedback')
                            ->label('Commentaire global du formateur')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Correction des réponses')
                    ->schema([
                        Repeater::make('answers')
                            ->relationship()
                            ->schema([
                                TextInput::make('question_text')
                                    ->label('Question')
                                    ->formatStateUsing(fn ($record) => $record?->question?->question_text)
                                    ->disabled()
                                    ->columnSpanFull(),
                                Textarea::make('answer_text')
                                    ->label('Réponse de l\'étudiant')
                                    ->disabled()
                                    ->columnSpanFull(),
                                TextInput::make('points_awarded')
                                    ->label('Points accordés')
                                    ->numeric()
                                    ->required(),
                                Toggle::make('is_correct')
                                    ->label('Est correcte ?'),
                            ])
                            ->columns(2)
                            ->disableItemCreation()
                            ->disableItemDeletion()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => 'Réponse'),
                    ]),
                DateTimePicker::make('started_at')->disabled(),
                DateTimePicker::make('last_activity_at')
                    ->label('Dernière activité')
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('completed_at')->disabled(),
                KeyValue::make('question_order')
                    ->label('Ordre des questions tirées')
                    ->disabled()
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }
}
