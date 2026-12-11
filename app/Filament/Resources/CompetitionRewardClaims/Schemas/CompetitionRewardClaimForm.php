<?php

namespace App\Filament\Resources\CompetitionRewardClaims\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CompetitionRewardClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('announcement_registration_id')
                    ->label('Inscription au concours')
                    ->relationship('registration', 'id')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('announcement_id')
                    ->relationship('announcement', 'title')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('formation_id')
                    ->relationship('formation', 'title'),
                Select::make('formation_registration_id')
                    ->relationship('formationRegistration', 'id'),
                Select::make('mentoring_mode')
                    ->options(['online' => 'En ligne', 'in_person' => 'En présentiel', 'hybrid' => 'Hybride'])
                    ->required()
                    ->default('online'),
                KeyValue::make('availability')
                    ->label('Disponibilités')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(['requested' => 'Demandée', 'confirmed' => 'Confirmée', 'in_progress' => 'En cours', 'completed' => 'Terminée', 'cancelled' => 'Annulée'])
                    ->required()
                    ->default('requested'),
                Select::make('confirmed_by')
                    ->label('Confirmée par')
                    ->relationship('confirmer', 'name')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('requested_at'),
                DateTimePicker::make('oral_verified_at'),
                DateTimePicker::make('confirmed_at'),
                DateTimePicker::make('completed_at'),
                Textarea::make('trainer_note')
                    ->columnSpanFull(),
            ]);
    }
}
