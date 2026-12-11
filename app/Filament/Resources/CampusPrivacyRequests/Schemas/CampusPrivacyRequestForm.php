<?php

namespace App\Filament\Resources\CampusPrivacyRequests\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CampusPrivacyRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('request_type')
                    ->options(['export' => 'Exporter mes données', 'delete' => 'Supprimer mon compte'])
                    ->required(),
                Select::make('status')
                    ->options(['pending' => 'En attente', 'processing' => 'En cours', 'completed' => 'Terminée', 'rejected' => 'Refusée'])
                    ->required()
                    ->default('pending'),
                Textarea::make('message')
                    ->columnSpanFull(),
                Select::make('resolved_by')
                    ->label('Traité par')
                    ->relationship('resolver', 'name')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}
