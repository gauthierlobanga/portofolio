<?php

namespace App\Filament\Resources\CampusAcademicAttendances\Pages;

use App\Filament\Resources\CampusAcademicAttendances\CampusAcademicAttendanceResource;
use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusAcademicAttendances extends ListCampusResourceRecords
{
    protected static string $resource = CampusAcademicAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes'),
            'registered' => Tab::make('Inscrits')
                ->badge(CampusAcademicAttendanceResource::getEloquentQuery()->where('status', 'registered')->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedUser)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'registered')),
            'present' => Tab::make('Présents')
                ->badge(CampusAcademicAttendanceResource::getEloquentQuery()->where('status', 'present')->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'present')),
            'late' => Tab::make('En retard')
                ->badge(CampusAcademicAttendanceResource::getEloquentQuery()->where('status', 'late')->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedClock)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'late')),
            'absent' => Tab::make('Absents')
                ->badge(CampusAcademicAttendanceResource::getEloquentQuery()->where('status', 'absent')->count())
                ->badgeColor('danger')
                ->icon(Heroicon::OutlinedXCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'absent')),
            'excused' => Tab::make('Justifiés')
                ->badge(CampusAcademicAttendanceResource::getEloquentQuery()->where('status', 'excused')->count())
                ->badgeColor('info')
                ->icon(Heroicon::OutlinedDocumentCheck)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'excused')),
        ];
    }
}
