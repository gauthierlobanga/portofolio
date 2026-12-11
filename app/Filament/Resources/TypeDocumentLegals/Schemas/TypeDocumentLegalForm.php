<?php

namespace App\Filament\Resources\TypeDocumentLegals\Schemas;

use App\Models\TypeDocumentLegal;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TypeDocumentLegalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Code')
                    ->required()
                    ->maxLength(80)
                    ->unique(ignoreRecord: true),
                TextInput::make('nom')
                    ->label('Nom du document')
                    ->required()
                    ->maxLength(180),
                Textarea::make('description')
                    ->label('Description')
                    ->rows(4)
                    ->columnSpanFull(),
                TextInput::make('autorite_emettrice')
                    ->label('Autorité émettrice')
                    ->maxLength(180),
                Toggle::make('est_obligatoire')
                    ->label('Document obligatoire')
                    ->default(false),
                Select::make('forme_juridique')
                    ->label('Forme juridique')
                    ->options(TypeDocumentLegal::getFormeJuridiqueOptions())
                    ->required(),
                TextInput::make('ordre')
                    ->label('Ordre d’affichage')
                    ->numeric()
                    ->default(0),
            ]);
    }
}
