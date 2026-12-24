<?php

namespace App\Filament\Resources\PlatformUserConsents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PlatformUserConsentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('purpose')
                    ->required(),
                Toggle::make('accepted')
                    ->required(),
                TextInput::make('version')
                    ->required(),
                DateTimePicker::make('accepted_at'),
                DateTimePicker::make('revoked_at'),
            ]);
    }
}
