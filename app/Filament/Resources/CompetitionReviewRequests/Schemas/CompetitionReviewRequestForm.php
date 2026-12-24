<?php

namespace App\Filament\Resources\CompetitionReviewRequests\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CompetitionReviewRequestForm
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
                Select::make('submitted_by')
                    ->label('Apprenant')
                    ->relationship('submitter', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('reviewed_by')
                    ->label('Examinateur')
                    ->relationship('reviewer', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('request_type')
                    ->options(['appeal' => 'Réclamation', 'recheck' => 'Nouvelle correction'])
                    ->required()
                    ->default('appeal'),
                Textarea::make('message')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('response')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(['pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Refusée'])
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('reviewed_at'),
            ]);
    }
}
