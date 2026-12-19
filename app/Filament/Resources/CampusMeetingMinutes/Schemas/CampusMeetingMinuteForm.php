<?php

namespace App\Filament\Resources\CampusMeetingMinutes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CampusMeetingMinuteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campus_meeting_id')
                    ->relationship('meeting', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('author_id')
                    ->relationship('author', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Textarea::make('summary')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('decisions'),
                TextInput::make('next_steps'),
                Toggle::make('published')
                    ->required(),
            ]);
    }
}
