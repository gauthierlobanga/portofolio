<?php

namespace App\Filament\Resources\RewardRedemptions\Pages;

use App\Filament\Resources\RewardRedemptions\RewardRedemptionResource;
use App\Filament\Resources\RewardRedemptions\Widgets\RewardRedemptionStatsWidget;
use App\Models\RewardRedemption;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRewardRedemptions extends ListRecords
{
    protected static string $resource = RewardRedemptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            RewardRedemptionStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('À traiter')
                ->badge(fn (): int => RewardRedemption::query()->where('status', RewardRedemption::STATUS_PENDING)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RewardRedemption::STATUS_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->badge(fn (): int => RewardRedemption::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'fulfilled' => Tab::make('Accordées')
                ->badge(fn (): int => RewardRedemption::query()->where('status', RewardRedemption::STATUS_FULFILLED)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RewardRedemption::STATUS_FULFILLED))
                ->excludeQueryWhenResolvingRecord(),
            'cancelled' => Tab::make('Annulées')
                ->badge(fn (): int => RewardRedemption::query()->where('status', RewardRedemption::STATUS_CANCELLED)->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RewardRedemption::STATUS_CANCELLED))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
