<?php

namespace App\Filament\Resources\CampusInstitutions\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CampusInstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->label('Clé du profil Campus')
                    ->helperText('Cette valeur identifie l’établissement dans les profils déjà enregistrés. Elle ne doit pas changer après création.')
                    ->required()
                    ->maxLength(180)
                    ->unique(ignoreRecord: true)
                    ->readOnly(fn (string $operation): bool => $operation === 'edit'),
                TextInput::make('label')
                    ->label('Nom affiché')
                    ->required()
                    ->maxLength(180),
                TextInput::make('description')
                    ->label('Description et ville')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('logo_key')
                    ->label('Clé du logo historique')
                    ->helperText('Utilisée pour retrouver un logo existant dans campus/institutions si aucun fichier personnalisé n’est ajouté.')
                    ->maxLength(120),
                FileUpload::make('logo_path')
                    ->label('Logo de l’établissement')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(3072)
                    ->disk('public')
                    ->directory('campus/institutions/logos')
                    ->visibility('public')
                    ->helperText('PNG, JPG ou WebP · 3 Mo maximum. Le logo apparaît dans le choix de l’établissement.'),
                TextInput::make('sort_order')
                    ->label('Ordre d’affichage')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(65535),
                Toggle::make('is_active')
                    ->label('Disponible dans les inscriptions Campus')
                    ->default(true)
                    ->required(),
            ]);
    }
}
