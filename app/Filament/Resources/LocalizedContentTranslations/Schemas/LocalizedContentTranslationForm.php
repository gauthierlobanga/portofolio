<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Schemas;

use Filament\Forms\Components\DateTimePicker;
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
                Select::make('translated_by')
                    ->label('Traduit par')
                    ->relationship('translator', 'name')
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('published_at')
                    ->label('Publié le')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
