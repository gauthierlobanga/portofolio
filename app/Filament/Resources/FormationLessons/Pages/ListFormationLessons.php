<?php

namespace App\Filament\Resources\FormationLessons\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\FormationLessons\FormationLessonResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListFormationLessons extends ListCampusResourceRecords
{
    protected static string $resource = FormationLessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les leçons'),
            'published' => Tab::make('Publiées')
                ->badge(FormationLessonResource::getEloquentQuery()->where('is_published', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', true)),
            'draft' => Tab::make('Brouillons')
                ->badge(FormationLessonResource::getEloquentQuery()->where('is_published', false)->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_published', false)),
            'preview' => Tab::make('Aperçus gratuits')
                ->badge(FormationLessonResource::getEloquentQuery()->where('is_preview', true)->count())
                ->badgeColor('info')
                ->icon(Heroicon::OutlinedEye)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_preview', true)),
        ];
    }
}
