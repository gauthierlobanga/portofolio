<?php

namespace App\Filament\Resources\CommunityPosts\Schemas;

use App\Models\CommunityPost;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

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
                Select::make('category')
                    ->options(CommunityPost::categories())
                    ->required()
                    ->default('discussion'),
                TextInput::make('title')
                    ->required(),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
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
