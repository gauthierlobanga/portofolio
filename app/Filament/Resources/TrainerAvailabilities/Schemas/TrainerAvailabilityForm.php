<?php

namespace App\Filament\Resources\TrainerAvailabilities\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainerAvailabilityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('trainer_id')
                    ->relationship('trainer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DateTimePicker::make('starts_at')
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->after('starts_at')
                    ->required(),
                Select::make('modality')
                    ->options([
                        'online' => 'En ligne',
                        'in_person' => 'En présentiel',
                        'hybrid' => 'Hybride',
                    ])
                    ->required()
                    ->default('online'),
                Toggle::make('is_available')
                    ->required(),
            ]);
    }
}
