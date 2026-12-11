<?php

namespace App\Filament\Resources\CookieConsents\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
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
            ]);
    }
}
