<?php

namespace App\Filament\Resources\PaymentCoupons\Pages;

use App\Filament\Resources\PaymentCoupons\PaymentCouponResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentCoupon extends CreateRecord
{
    protected static string $resource = PaymentCouponResource::class;
}
