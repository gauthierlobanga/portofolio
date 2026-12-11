<?php

namespace App\Filament\Resources\FormationCertificates\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FormationCertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('formation_registration_id')
                    ->label('Inscription')
                    ->relationship('registration', 'id')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('formation_id')
                    ->relationship('formation', 'title')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('certificate_number')
                    ->required(),
                DateTimePicker::make('issued_at')
                    ->required(),
                DateTimePicker::make('published_at'),
                DateTimePicker::make('revoked_at'),
            ]);
    }
}
