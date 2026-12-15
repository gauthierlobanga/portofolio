<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentCoupon extends Model
{
    use HasFactory, HasUuids;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TARGET_ALL = 'all';

    public const TARGET_SUBSCRIPTION = 'subscription';

    public const TARGET_FORMATION = 'formation';

    public const TARGET_MODULE = 'module';

    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'currency',
        'applies_to',
        'min_amount',
        'max_uses',
        'used_count',
        'user_id',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));
        });
    }

    /**
     * @return array<string, string>
     */
    public static function targetOptions(): array
    {
        return [
            self::TARGET_ALL => __('Tous les paiements'),
            self::TARGET_SUBSCRIPTION => __('Abonnements Premium'),
            self::TARGET_FORMATION => __('Formations'),
            self::TARGET_MODULE => __('Modules payants'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(?\DateTimeInterface $at = null): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo($at ?? now());
    }

    public function isValidFor(User $user, string $targetType, float $amount, ?\DateTimeInterface $at = null): bool
    {
        $at ??= now();

        if (! $this->is_active) {
            return false;
        }

        if ($this->user_id !== null && (string) $this->user_id !== (string) $user->getKey()) {
            return false;
        }

        if ($this->applies_to !== self::TARGET_ALL && $this->applies_to !== $targetType) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->greaterThan($at)) {
            return false;
        }

        if ($this->isExpired($at)) {
            return false;
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        if ($this->min_amount !== null && $amount < (float) $this->min_amount) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $baseAmount): float
    {
        if ($baseAmount <= 0) {
            return 0.0;
        }

        $discount = $this->discount_type === self::TYPE_PERCENT
            ? round($baseAmount * ((float) $this->discount_value / 100), 2)
            : round((float) $this->discount_value, 2);

        return min($baseAmount, max(0.0, $discount));
    }
}
