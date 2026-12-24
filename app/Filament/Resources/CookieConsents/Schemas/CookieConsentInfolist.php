<?php

namespace App\Filament\Resources\CookieConsents\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CookieConsentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user.name')
                    ->label('Compte')
                    ->placeholder('Visiteur'),
                TextEntry::make('preferences')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime(),
            ]);
    }
}
