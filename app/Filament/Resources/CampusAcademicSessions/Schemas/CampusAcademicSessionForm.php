<?php

namespace App\Filament\Resources\CampusAcademicSessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusAcademicSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('campus_cohort_id'),
                TextInput::make('campus_group_id'),
                Select::make('formation_id')
                    ->relationship('formation', 'title'),
                Select::make('trainer_id')
                    ->relationship('trainer', 'name'),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('type')
                    ->required()
                    ->default('class'),
                TextInput::make('modality')
                    ->required()
                    ->default('in_person'),
                TextInput::make('location'),
                TextInput::make('meeting_url')
                    ->url(),
                DateTimePicker::make('starts_at')
                    ->required(),
                DateTimePicker::make('ends_at'),
                DateTimePicker::make('attendance_locked_at'),
            ]);
    }
}
