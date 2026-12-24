<?php

namespace App\Filament\Resources\CampusCohorts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CampusCohortForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Promotion et cohorte')
                    ->schema([
                        Select::make('campus_group_id')
                            ->relationship('group', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(160),
                        TextInput::make('academic_year')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('semester')
                            ->maxLength(60),
                        Select::make('status')
                            ->options([
                                'draft' => 'Brouillon',
                                'active' => 'En cours',
                                'completed' => 'Terminée',
                                'archived' => 'Archivée',
                            ])
                            ->required()
                            ->default('draft'),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Calendrier académique')
                    ->schema([
                        DateTimePicker::make('starts_at'),
                        DateTimePicker::make('ends_at')
                            ->after('starts_at'),
                    ])
                    ->columns(2),
            ]);
    }
}
