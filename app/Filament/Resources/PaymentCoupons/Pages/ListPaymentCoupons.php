<?php

namespace App\Filament\Resources\PaymentCoupons\Pages;

use App\Filament\Resources\PaymentCoupons\PaymentCouponResource;
use App\Models\PaymentCoupon;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPaymentCoupons extends ListRecords
{
    protected static string $resource = PaymentCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Activés')
                ->badge(fn (): int => PaymentCoupon::query()->where('is_active', true)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Tous')
                ->badge(fn (): int => PaymentCoupon::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'expired' => Tab::make('Expirés')
                ->badge(fn (): int => PaymentCoupon::query()->whereNotNull('expires_at')->where('expires_at', '<=', now())->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('expires_at')->where('expires_at', '<=', now()))
                ->excludeQueryWhenResolvingRecord(),
            'exhausted' => Tab::make('Épuisés')
                ->badge(fn (): int => PaymentCoupon::query()->whereNotNull('max_uses')->whereColumn('used_count', '>=', 'max_uses')->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('max_uses')->whereColumn('used_count', '>=', 'max_uses'))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
