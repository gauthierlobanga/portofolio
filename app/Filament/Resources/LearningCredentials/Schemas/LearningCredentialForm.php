<?php

namespace App\Filament\Resources\LearningCredentials\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearningCredentialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('formation_id')
                    ->relationship('formation', 'title'),
                TextInput::make('formation_certificate_id'),
                TextInput::make('credential_number')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('skills'),
                TextInput::make('criteria'),
                DateTimePicker::make('issued_at')
                    ->required(),
                DateTimePicker::make('expires_at'),
                DateTimePicker::make('revoked_at'),
                Textarea::make('revocation_reason')
                    ->columnSpanFull(),
            ]);
    }
}
