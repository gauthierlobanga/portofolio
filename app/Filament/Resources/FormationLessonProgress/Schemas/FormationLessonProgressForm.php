<?php

namespace App\Filament\Resources\FormationLessonProgress\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FormationLessonProgressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('formation_lesson_id')
                    ->relationship('lesson', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('position_seconds')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('duration_seconds')
                    ->numeric(),
                TextInput::make('completion_percent')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('completed_at'),
                DateTimePicker::make('last_accessed_at'),
            ]);
    }
}
