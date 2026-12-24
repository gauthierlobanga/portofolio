<?php

namespace App\Filament\Resources\CampusMeetingTasks\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\CampusMeetingTasks\CampusMeetingTaskResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusMeetingTasks extends ListCampusResourceRecords
{
    protected static string $resource = CampusMeetingTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $now = now();

        return [
            'all' => Tab::make('Toutes les tâches'),
            'open' => Tab::make('Ouvertes')
                ->badge(CampusMeetingTaskResource::getEloquentQuery()->where('status', 'open')->count())
                ->badgeColor('primary')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'open')),
            'overdue' => Tab::make('En retard')
                ->badge(CampusMeetingTaskResource::getEloquentQuery()
                    ->where('status', 'open')
                    ->where('due_at', '<', $now)
                    ->count())
                ->badgeColor('danger')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', 'open')
                    ->where('due_at', '<', $now)),
        ];
    }
}
