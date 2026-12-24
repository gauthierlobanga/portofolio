<?php

namespace App\Filament\Resources\PaymentCoupons\Pages;

use App\Filament\Resources\PaymentCoupons\PaymentCouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentCoupons extends ListRecords
{
    protected static string $resource = PaymentCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
