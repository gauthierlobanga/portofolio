<?php

namespace App\Filament\Resources\CookieConsents\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CookieConsentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Compte')
                    ->relationship('user', 'name')
                    ->disabled(),
                KeyValue::make('preferences')
                    ->label('Préférences enregistrées')
                    ->disabled()
                    ->columnSpanFull(),
                TextInput::make('ip_address')
                    ->label('Adresse IP')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('session_id')
                    ->label('Session')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('user_agent')
                    ->label('Navigateur')
                    ->disabled()
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }
}
