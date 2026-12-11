<?php

namespace App\Filament\Resources\CampusMeetings\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusMeetingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Apprenant')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('trainer_id')
                    ->label('Encadrant')
                    ->relationship('trainer', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('campus_project_id')
                    ->label('Projet Campus')
                    ->relationship('project', 'title')
                    ->searchable()
                    ->preload(),
                TextInput::make('topic')
                    ->required(),
                Select::make('modality')
                    ->options(['online' => 'En ligne', 'in_person' => 'En présentiel', 'hybrid' => 'Hybride'])
                    ->required()
                    ->default('online'),
                DateTimePicker::make('requested_at'),
                DateTimePicker::make('starts_at'),
                Select::make('status')
                    ->options(['requested' => 'Demandé', 'confirmed' => 'Confirmé', 'completed' => 'Terminé', 'cancelled' => 'Annulé'])
                    ->required()
                    ->default('requested'),
                TextInput::make('meeting_url')
                    ->url(),
                Textarea::make('student_note')
                    ->columnSpanFull(),
                Textarea::make('trainer_note')
                    ->columnSpanFull(),
                DateTimePicker::make('cancelled_at'),
            ]);
    }
}
