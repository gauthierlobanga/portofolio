<?php

namespace App\Filament\Resources\TypeDocumentLegals\Tables;

use App\Models\TypeDocumentLegal;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TypeDocumentLegalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nom')
                    ->label('Document')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('autorite_emettrice')
                    ->label('Autorité')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('forme_juridique')
                    ->label('Forme juridique')
                    ->formatStateUsing(fn (?string $state): string => TypeDocumentLegal::getFormeJuridiqueLabel($state)),
                IconColumn::make('est_obligatoire')
                    ->label('Obligatoire')
                    ->boolean(),
                TextColumn::make('ordre')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('forme_juridique')
                    ->options(TypeDocumentLegal::getFormeJuridiqueOptions()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
