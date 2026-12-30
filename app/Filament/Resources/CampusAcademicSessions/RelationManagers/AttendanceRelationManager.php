<?php

namespace App\Filament\Resources\CampusAcademicSessions\RelationManagers;

use App\Filament\Resources\CampusAcademicAttendances\CampusAcademicAttendanceResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendanceRelationManager extends RelationManager
{
    protected static string $relationship = 'attendance';

    public function form(Schema $schema): Schema
    {
        return CampusAcademicAttendanceResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Apprenant'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('Présence'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success',
                        'late' => 'warning',
                        'absent' => 'danger',
                        'excused' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('checked_in_at')
                    ->label(__('Pointé le'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('checkin_method')
                    ->label(__('Méthode'))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'registered' => __('Inscrit'),
                        'present' => __('Présent'),
                        'absent' => __('Absent'),
                        'late' => __('En retard'),
                        'excused' => __('Justifié'),
                    ]),
            ]);
    }
}
