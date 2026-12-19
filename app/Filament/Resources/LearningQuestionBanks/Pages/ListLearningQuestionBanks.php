<?php

namespace App\Filament\Resources\LearningQuestionBanks\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearningQuestionBanks\LearningQuestionBankResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLearningQuestionBanks extends ListCampusResourceRecords
{
    protected static string $resource = LearningQuestionBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes les banques'),
            'active' => Tab::make('Actives')
                ->badge(LearningQuestionBankResource::getEloquentQuery()->where('is_active', true)->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true)),
            'inactive' => Tab::make('Inactives')
                ->badge(LearningQuestionBankResource::getEloquentQuery()->where('is_active', false)->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false)),
        ];
    }
}
