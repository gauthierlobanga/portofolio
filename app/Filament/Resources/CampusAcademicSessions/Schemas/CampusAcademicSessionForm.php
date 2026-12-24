<?php

namespace App\Filament\Resources\CampusAcademicSessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CampusAcademicSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cours et participants')
                    ->schema([
                        Select::make('campus_cohort_id')
                            ->relationship('cohort', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('campus_group_id')
                            ->relationship('group', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('formation_id')
                            ->relationship('formation', 'title')
                            ->searchable()
                            ->preload(),
                        Select::make('trainer_id')
                            ->relationship('trainer', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160),
                        TextInput::make('type')
                            ->required()
                            ->default('class'),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Modalité et planification')
                    ->schema([
                        Select::make('modality')
                            ->options([
                                'online' => 'En ligne',
                                'in_person' => 'En présentiel',
                                'hybrid' => 'Hybride',
                            ])
                            ->required()
                            ->default('in_person')
                            ->live(),
                        TextInput::make('location')
                            ->visible(fn (Get $get): bool => in_array($get('modality'), ['in_person', 'hybrid'], true)),
                        TextInput::make('meeting_url')
                            ->url()
                            ->visible(fn (Get $get): bool => in_array($get('modality'), ['online', 'hybrid'], true)),
                        DateTimePicker::make('starts_at')
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->after('starts_at'),
                        DateTimePicker::make('attendance_locked_at'),
                    ])
                    ->columns(2),
            ]);
    }
}
