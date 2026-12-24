<?php

namespace App\Filament\Resources\CampusInstitutions\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CampusInstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(fn ($record): ?string => $record->logoUrl()),
                TextColumn::make('label')
                    ->label('Établissement')
                    ->description(fn ($record): string => $record->description)
                    ->searchable(['label', 'description'])
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Clé profil')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('sort_order')
                    ->label('Ordre')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Disponible')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Disponibilité'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
