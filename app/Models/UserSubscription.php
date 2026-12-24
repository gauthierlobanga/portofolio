<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserSubscription extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REJECTED = 'rejected';

    public const METHOD_MOBILE_MONEY = 'mobile_money';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    public const METHOD_STRIPE = 'stripe';

    public const METHOD_POINTS = 'points';

    protected $fillable = [
        'user_id',
        'plan_abonnement_id',
        'coupon_id',
        'status',
        'payment_method',
        'payment_provider',
        'payment_reference',
        'stripe_session_id',
        'phone_number',
        'amount',
        'discount_amount',
        'currency',
        'invoice_number',
        'payment_notes',
        'admin_notes',
        'starts_at',
        'ends_at',
        'approved_at',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscription): void {
            if (blank($subscription->invoice_number)) {
                $subscription->invoice_number = 'INV-SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => __('En vérification'),
            self::STATUS_ACTIVE => __('Actif'),
            self::STATUS_EXPIRED => __('Expiré'),
            self::STATUS_CANCELLED => __('Annulé'),
            self::STATUS_REJECTED => __('Refusé'),
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $window): void {
                $window->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $window): void {
                $window->whereNull('ends_at')->orWhere('ends_at', '>', now());
            });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanAbonnement::class, 'plan_abonnement_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(PaymentCoupon::class, 'coupon_id');
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ($this->starts_at === null || ! $this->starts_at->isFuture())
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }
}
