<?php

namespace App\Filament\Resources\CampusMeetingTasks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusMeetingTaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('campus_meeting_id')
                    ->required(),
                TextInput::make('assigned_to'),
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
