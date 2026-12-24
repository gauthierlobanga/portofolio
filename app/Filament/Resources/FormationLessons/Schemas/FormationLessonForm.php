<?php

namespace App\Filament\Resources\FormationLessons\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FormationLessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leçon')
                    ->schema([
                        Select::make('formation_chapter_id')
                            ->relationship('chapter', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('formation_module_id')
                            ->relationship('module', 'title')
                            ->searchable()
                            ->preload(),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(180),
                        Textarea::make('summary')
                            ->columnSpanFull(),
                        Textarea::make('content')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Médias et ressources')
                    ->schema([
                        TextInput::make('video_url')
                            ->url(),
                        TextInput::make('duration_seconds')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('transcript_path'),
                        TextInput::make('subtitle_path'),
                        TagsInput::make('download_urls')
                            ->separator(','),
                    ])
                    ->columns(2),
                Section::make('Publication')
                    ->schema([
                        Toggle::make('is_preview')
                            ->label('Disponible en aperçu')
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Publiée')
                            ->required(),
                        TextInput::make('sort_order')
                            ->required()
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(3),
            ]);
    }
}
