<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRedemption extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'reward_catalog_item_id',
        'points_spent',
        'status',
        'code',
        'granted_coupon_id',
        'granted_registration_id',
        'granted_module_purchase_id',
        'granted_subscription_id',
        'notes',
        'fulfilled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'points_spent' => 'integer',
            'fulfilled_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => __('En attente'),
            self::STATUS_FULFILLED => __('Accordée'),
            self::STATUS_CANCELLED => __('Annulée'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(RewardCatalogItem::class, 'reward_catalog_item_id');
    }

    public function grantedCoupon(): BelongsTo
    {
        return $this->belongsTo(PaymentCoupon::class, 'granted_coupon_id');
    }

    public function grantedRegistration(): BelongsTo
    {
        return $this->belongsTo(FormationRegistration::class, 'granted_registration_id');
    }

    public function grantedModulePurchase(): BelongsTo
    {
        return $this->belongsTo(FormationModulePurchase::class, 'granted_module_purchase_id');
    }

    public function grantedSubscription(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class, 'granted_subscription_id');
    }
}
