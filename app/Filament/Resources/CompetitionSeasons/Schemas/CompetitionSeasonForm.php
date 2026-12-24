<?php

namespace App\Filament\Resources\CompetitionSeasons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CompetitionSeasonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(160),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('ends_at'),
                Select::make('status')
                    ->options(['draft' => 'Brouillon', 'upcoming' => 'À venir', 'active' => 'En cours', 'completed' => 'Terminée', 'archived' => 'Archivée'])
                    ->required()
                    ->default('draft'),
                Select::make('created_by')
                    ->label('Créée par')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }
}
