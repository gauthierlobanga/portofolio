<?php

namespace App\Filament\Resources\TypeDocumentLegals\Schemas;

use App\Models\TypeDocumentLegal;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class TypeDocumentLegalInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code'),
                TextEntry::make('nom')
                    ->label('Document'),
                TextEntry::make('description')
                    ->columnSpanFull(),
                TextEntry::make('autorite_emettrice')
                    ->label('Autorité émettrice')
                    ->placeholder('—'),
                TextEntry::make('forme_juridique')
                    ->formatStateUsing(fn (?string $state): string => TypeDocumentLegal::getFormeJuridiqueLabel($state)),
                IconEntry::make('est_obligatoire')
                    ->boolean(),
                TextEntry::make('ordre')
                    ->numeric(),
            ]);
    }
}
