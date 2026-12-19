<?php

namespace App\Filament\Resources\CareerOpportunities\Tables;

use App\Models\CareerOpportunity;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

class CareerOpportunitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->persistInSession()
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('creator.name')
                    ->label('Créée par')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('publication_status')
                    ->label('État')
                    ->state(fn (CareerOpportunity $record): string => match (true) {
                        $record->published_at === null => 'Brouillon',
                        $record->published_at->isFuture() => 'Programmée',
                        $record->expires_at?->isPast() => 'Expirée',
                        default => 'En cours',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'En cours' => 'success',
                        'Programmée' => 'info',
                        'Expirée' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('company')
                    ->searchable(),
                TextColumn::make('type')
                    ->searchable(),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('apply_url')
                    ->searchable(),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('applications_count')
                    ->counts('applications')
                    ->label('Candidatures')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->emptyStateHeading('Aucune opportunité professionnelle')
            ->emptyStateDescription('Publiez une opportunité pour la proposer aux apprenants et aux diplômés.')
            ->emptyStateIcon('heroicon-o-briefcase')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
