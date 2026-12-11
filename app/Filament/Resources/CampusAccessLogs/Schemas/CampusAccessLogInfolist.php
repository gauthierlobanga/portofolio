<?php

namespace App\Filament\Resources\CampusAccessLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CampusAccessLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('student.name')
                    ->label('Apprenant'),
                TextEntry::make('actor.name')
                    ->label('Utilisateur')
                    ->placeholder('-'),
                TextEntry::make('action'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
