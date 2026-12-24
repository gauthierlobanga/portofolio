<?php

namespace App\Filament\Resources\CampusAcademicSessions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CampusAcademicSessionsTable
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
                TextColumn::make('cohort.name')
                    ->label('Cohorte')
                    ->searchable(),
                TextColumn::make('group.name')
                    ->label('Groupe')
                    ->searchable(),
                TextColumn::make('formation.title')
                    ->searchable(),
                TextColumn::make('trainer.name')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('type')
                    ->searchable(),
                TextColumn::make('modality')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'online' => 'En ligne',
                        'in_person' => 'En présentiel',
                        'hybrid' => 'Hybride',
                        default => $state,
                    })
                    ->color('info'),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('meeting_url')
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('attendance_locked_at')
                    ->dateTime()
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
                SelectFilter::make('modality')
                    ->options([
                        'online' => 'En ligne',
                        'in_person' => 'En présentiel',
                        'hybrid' => 'Hybride',
                    ]),
            ])
            ->emptyStateHeading('Aucune séance académique')
            ->emptyStateDescription('Planifiez une séance pour organiser les cours et le suivi des apprenants.')
            ->emptyStateIcon('heroicon-o-calendar-days')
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
