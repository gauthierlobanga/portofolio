<?php

namespace App\Filament\Resources\LearnerRepositoryConnections\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearnerRepositoryConnectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('provider')
                    ->required(),
                TextInput::make('external_user_id'),
                TextInput::make('repository_url')
                    ->url(),
                DateTimePicker::make('connected_at'),
            ]);
    }
}
