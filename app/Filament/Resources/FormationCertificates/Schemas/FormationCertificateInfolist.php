<?php

namespace App\Filament\Resources\FormationCertificates\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class FormationCertificateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('formation_registration_id'),
                TextEntry::make('formation.title')
                    ->label('Formation'),
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('certificate_number'),
                TextEntry::make('issued_at')
                    ->dateTime(),
                TextEntry::make('published_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('revoked_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
