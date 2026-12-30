<?php

namespace App\Filament\Resources\UserSubscriptions\Pages;

use App\Filament\Resources\UserSubscriptions\UserSubscriptionResource;
use App\Filament\Resources\UserSubscriptions\Widgets\UserSubscriptionStatsWidget;
use App\Models\UserSubscription;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUserSubscriptions extends ListRecords
{
    protected static string $resource = UserSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            UserSubscriptionStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('À vérifier')
                ->icon('heroicon-o-clock')
                ->badge(fn (): int => UserSubscription::query()->where('status', UserSubscription::STATUS_PENDING)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserSubscription::STATUS_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Tous')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => UserSubscription::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'active' => Tab::make('Actifs')
                ->icon('heroicon-o-check-badge')
                ->badge(fn (): int => UserSubscription::query()->where('status', UserSubscription::STATUS_ACTIVE)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserSubscription::STATUS_ACTIVE))
                ->excludeQueryWhenResolvingRecord(),
            'expired' => Tab::make('Expirés')
                ->icon('heroicon-o-calendar-days')
                ->badge(fn (): int => UserSubscription::query()->where('status', UserSubscription::STATUS_EXPIRED)->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserSubscription::STATUS_EXPIRED))
                ->excludeQueryWhenResolvingRecord(),
            'cancelled' => Tab::make('Annulés')
                ->icon('heroicon-o-no-symbol')
                ->badge(fn (): int => UserSubscription::query()->where('status', UserSubscription::STATUS_CANCELLED)->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserSubscription::STATUS_CANCELLED))
                ->excludeQueryWhenResolvingRecord(),
            'rejected' => Tab::make('Refusés')
                ->icon('heroicon-o-x-circle')
                ->badge(fn (): int => UserSubscription::query()->where('status', UserSubscription::STATUS_REJECTED)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserSubscription::STATUS_REJECTED))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
