<?php

namespace App\Filament\Resources\FormationModulePurchases\Pages;

use App\Filament\Resources\FormationModulePurchases\FormationModulePurchaseResource;
use App\Models\FormationModulePurchase;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFormationModulePurchases extends ListRecords
{
    protected static string $resource = FormationModulePurchaseResource::class;

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('À valider')
                ->icon('heroicon-o-clock')
                ->badge(fn (): int => FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_PENDING)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationModulePurchase::STATUS_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Tous')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => FormationModulePurchase::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'paid' => Tab::make('Payés')
                ->icon('heroicon-o-check-circle')
                ->badge(fn (): int => FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_PAID)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationModulePurchase::STATUS_PAID))
                ->excludeQueryWhenResolvingRecord(),
            'rejected' => Tab::make('Refusés')
                ->icon('heroicon-o-x-circle')
                ->badge(fn (): int => FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_REJECTED)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationModulePurchase::STATUS_REJECTED))
                ->excludeQueryWhenResolvingRecord(),
            'refunded' => Tab::make('Remboursés')
                ->icon('heroicon-o-arrow-uturn-left')
                ->badge(fn (): int => FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_REFUNDED)->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationModulePurchase::STATUS_REFUNDED))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
