<?php

namespace App\Filament\Resources\CampusMeetingTasks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusMeetingTaskForm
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
                Select::make('assigned_to')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                DateTimePicker::make('due_at'),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
            ]);
    }
}
