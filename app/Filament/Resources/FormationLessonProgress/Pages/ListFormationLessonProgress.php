<?php

namespace App\Filament\Resources\FormationLessonProgress\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\FormationLessonProgress\FormationLessonProgressResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListFormationLessonProgress extends ListCampusResourceRecords
{
    protected static string $resource = FormationLessonProgressResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les progressions'),
            'in_progress' => Tab::make('En cours')
                ->badge(FormationLessonProgressResource::getEloquentQuery()->whereNull('completed_at')->count())
                ->badgeColor('primary')
                ->icon(Heroicon::OutlinedPlayCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('completed_at')),
            'completed' => Tab::make('Terminées')
                ->badge(FormationLessonProgressResource::getEloquentQuery()->whereNotNull('completed_at')->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('completed_at')),
        ];
    }
}
