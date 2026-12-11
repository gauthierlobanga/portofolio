<?php

namespace App\Filament\Resources\CampusAccessLogs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusAccessLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->relationship('student', 'name')
                    ->required(),
                Select::make('actor_id')
                    ->relationship('actor', 'name'),
                TextInput::make('action')
                    ->required(),
                TextInput::make('metadata'),
            ]);
    }
}
