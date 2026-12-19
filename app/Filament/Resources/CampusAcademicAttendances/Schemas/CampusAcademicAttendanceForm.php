<?php

namespace App\Filament\Resources\CampusAcademicAttendances\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusAcademicAttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campus_academic_session_id')
                    ->relationship('session', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('status')
                    ->options([
                        'registered' => 'Inscrit',
                        'present' => 'Présent',
                        'absent' => 'Absent',
                        'late' => 'En retard',
                        'excused' => 'Justifié',
                    ])
                    ->required()
                    ->default('registered'),
                DateTimePicker::make('checked_in_at'),
                TextInput::make('checkin_method'),
                Textarea::make('justification')
                    ->columnSpanFull(),
                DateTimePicker::make('justified_at'),
            ]);
    }
}
