<?php

namespace App\Filament\Resources\FormationChapters\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\FormationChapters\FormationChapterResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListFormationChapters extends ListCampusResourceRecords
{
    protected static string $resource = FormationChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les chapitres'),
            'published' => Tab::make('Publiés')
                ->badge(FormationChapterResource::getEloquentQuery()->where('is_published', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', true)),
            'draft' => Tab::make('Brouillons')
                ->badge(FormationChapterResource::getEloquentQuery()->where('is_published', false)->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', false)),
        ];
    }
}
