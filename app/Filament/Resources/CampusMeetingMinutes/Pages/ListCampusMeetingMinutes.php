<?php

namespace App\Filament\Resources\CampusMeetingMinutes\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\CampusMeetingMinutes\CampusMeetingMinuteResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCampusMeetingMinutes extends ListCampusResourceRecords
{
    protected static string $resource = CampusMeetingMinuteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les comptes rendus'),
            'published' => Tab::make('Publiés')
                ->badge(CampusMeetingMinuteResource::getEloquentQuery()->where('published', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('published', true)),
            'draft' => Tab::make('Brouillons')
                ->badge(CampusMeetingMinuteResource::getEloquentQuery()->where('published', false)->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('published', false)),
        ];
    }
}
