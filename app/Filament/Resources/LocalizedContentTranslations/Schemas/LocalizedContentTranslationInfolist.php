<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LocalizedContentTranslationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('translatable_type')
                    ->label('Type de contenu'),
                TextEntry::make('translatable_id')
                    ->label('Contenu associé'),
                TextEntry::make('locale'),
                TextEntry::make('status'),
                TextEntry::make('translator.name')
                    ->label('Traduit par')
                    ->placeholder('—'),
                TextEntry::make('published_at')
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
