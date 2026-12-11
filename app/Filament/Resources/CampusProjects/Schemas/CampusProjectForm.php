<?php

namespace App\Filament\Resources\CampusProjects\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CampusProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Apprenant')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('academic_supervisor_id')
                    ->relationship('academicSupervisor', 'name'),
                Select::make('technical_supervisor_id')
                    ->relationship('technicalSupervisor', 'name'),
                TextInput::make('title')
                    ->required()
                    ->maxLength(180),
                Textarea::make('abstract')
                    ->columnSpanFull(),
                Select::make('phase')
                    ->options([
                        'proposal' => 'Proposition',
                        'research' => 'Recherche',
                        'development' => 'Développement',
                        'defense' => 'Soutenance',
                        'completed' => 'Terminé',
                    ])
                    ->required()
                    ->default('proposal'),
                Select::make('status')
                    ->options([
                        'active' => 'Actif',
                        'on_hold' => 'En pause',
                        'completed' => 'Terminé',
                        'cancelled' => 'Annulé',
                    ])
                    ->required()
                    ->default('active'),
                Repeater::make('milestones')
                    ->label('Étapes du projet')
                    ->schema([
                        TextInput::make('title')
                            ->label('Étape')
                            ->required(),
                        Toggle::make('completed')
                            ->label('Terminée'),
                    ])
                    ->defaultItems(0)
                    ->columnSpanFull(),
                DateTimePicker::make('defense_at'),
                TextInput::make('similarity_percent')
                    ->numeric(),
                TextInput::make('submission_url')
                    ->url(),
                DateTimePicker::make('submitted_at'),
            ]);
    }
}
