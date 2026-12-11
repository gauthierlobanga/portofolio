<?php

namespace App\Filament\Resources\CompetitionRewardMeetings\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CompetitionRewardMeetingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('competition_reward_claim_id')
                    ->label('Demande de récompense')
                    ->relationship('claim', 'id')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('trainer_id')
                    ->label('Encadrant')
                    ->relationship('trainer', 'name')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('starts_at'),
                Select::make('modality')
                    ->options(['online' => 'En ligne', 'in_person' => 'En présentiel', 'hybrid' => 'Hybride'])
                    ->required()
                    ->default('online'),
                TextInput::make('meeting_url')
                    ->url(),
                Select::make('status')
                    ->options(['requested' => 'Demandée', 'confirmed' => 'Confirmée', 'completed' => 'Terminée', 'cancelled' => 'Annulée'])
                    ->required()
                    ->default('requested'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
