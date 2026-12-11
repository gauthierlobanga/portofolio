<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class LocalizedContentTranslationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('locale')
                    ->options(['fr' => 'Français', 'en' => 'English'])
                    ->required(),
                KeyValue::make('data')
                    ->label('Contenu traduit')
                    ->keyLabel('Champ')
                    ->valueLabel('Traduction')
                    ->required()
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(['draft' => 'Brouillon', 'published' => 'Publié'])
                    ->required()
                    ->default('draft'),
            ]);
    }
}
