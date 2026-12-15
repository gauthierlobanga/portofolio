<?php

use App\Models\PaymentCoupon;
use App\Models\User;

it('expires a coupon at the exact expiration timestamp', function (): void {
    $expiresAt = now()->addHour();

    $coupon = PaymentCoupon::query()->make([
        'code' => 'EXACT-EXPIRY',
        'discount_type' => PaymentCoupon::TYPE_PERCENT,
        'discount_value' => 10,
        'applies_to' => PaymentCoupon::TARGET_ALL,
        'is_active' => true,
        'expires_at' => $expiresAt,
    ]);

    expect($coupon->isExpired($expiresAt))->toBeTrue()
        ->and($coupon->isValidFor(User::factory()->make(), PaymentCoupon::TARGET_FORMATION, 100, $expiresAt))->toBeFalse();
});

it('keeps a coupon without an expiration date valid when all other rules pass', function (): void {
    $coupon = PaymentCoupon::query()->make([
        'code' => 'NO-EXPIRY',
        'discount_type' => PaymentCoupon::TYPE_PERCENT,
        'discount_value' => 10,
        'applies_to' => PaymentCoupon::TARGET_ALL,
        'is_active' => true,
    ]);

    expect($coupon->isExpired())->toBeFalse()
        ->and($coupon->isValidFor(User::factory()->make(), PaymentCoupon::TARGET_FORMATION, 100))->toBeTrue();
});
