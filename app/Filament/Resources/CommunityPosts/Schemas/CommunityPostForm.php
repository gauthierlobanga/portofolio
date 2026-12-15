<?php

namespace App\Filament\Resources\CommunityPosts\Schemas;

use App\Models\CommunityPost;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CommunityPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('formation_id')
                    ->relationship('formation', 'title'),
                Select::make('campus_group_id')
                    ->label('Groupe Campus')
                    ->relationship('campusGroup', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('category')
                    ->options(CommunityPost::categories())
                    ->required()
                    ->default('discussion'),
                TextInput::make('title')
                    ->required(),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('poll_question')
                    ->label('Question du sondage')
                    ->maxLength(500)
                    ->helperText('Laissez vide si cette publication ne contient pas de sondage.'),
                TagsInput::make('poll_options')
                    ->label('Choix du sondage')
                    ->placeholder('Saisir un choix puis valider')
                    ->helperText('Ajoutez au moins deux choix pour configurer un sondage.'),
                Select::make('solution_comment_id')
                    ->label('Réponse retenue')
                    ->relationship('solutionComment', 'content')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->getOptionLabelFromRecordUsing(fn ($record): string => Str::limit(strip_tags($record->content ?? ''), 70)),
                TagsInput::make('tags')
                    ->separator(','),
                TextInput::make('resource_url')
                    ->label('Lien ressource / dépôt')
                    ->url()
                    ->maxLength(500),
                Toggle::make('is_pinned')
                    ->label('Épingler cette publication'),
                Toggle::make('is_solved')
                    ->label('Marquer comme résolu'),
                Toggle::make('is_locked')
                    ->label('Verrouiller les réponses'),
            ]);
    }
}
