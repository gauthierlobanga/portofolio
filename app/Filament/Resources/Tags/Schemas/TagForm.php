<?php

namespace App\Filament\Resources\Tags\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug'),
                TextInput::make('type'),
                TextInput::make('order_column')
                    ->numeric(),
                TextInput::make('color'),
                Toggle::make('is_active')
                    ->default(true),
            ]);
    }
}
