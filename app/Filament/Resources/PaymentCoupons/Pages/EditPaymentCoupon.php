<?php

namespace App\Filament\Resources\PaymentCoupons\Pages;

use App\Filament\Resources\PaymentCoupons\PaymentCouponResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentCoupon extends EditRecord
{
    protected static string $resource = PaymentCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
