<?php

namespace App\Filament\Resources\PostRevisions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PostRevisionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('post_id')
                    ->relationship('post', 'title')
                    ->required(),
                Select::make('editor_id')
                    ->relationship('editor', 'name'),
                TextInput::make('title')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('excerpt'),
                TextInput::make('content'),
                TextInput::make('metadata'),
                TextInput::make('status')
                    ->required(),
            ]);
    }
}
