<?php

namespace App\Filament\Resources\CampusCohorts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusCohortForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('campus_group_id'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('academic_year')
                    ->required(),
                TextInput::make('semester'),
                Textarea::make('description')
                    ->columnSpanFull(),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('ends_at'),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
            ]);
    }
}
