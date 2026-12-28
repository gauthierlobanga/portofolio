<?php

namespace App\Models;

use Database\Factories\FormationModulePurchaseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FormationModulePurchase extends Model
{
    /** @use HasFactory<FormationModulePurchaseFactory> */
    use HasFactory, HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'formation_module_id',
        'user_id',
        'status',
        'amount',
        'currency',
        'coupon_id',
        'discount_amount',
        'payment_reference',
        'payment_method',
        'payment_provider',
        'invoice_number',
        'terms_accepted_at',
        'approved_at',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (FormationModulePurchase $purchase): void {
            if (blank($purchase->invoice_number)) {
                $purchase->invoice_number = 'INV-MOD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }
        });

        static::saving(function (FormationModulePurchase $purchase): void {
            $purchase->approved_at = $purchase->status === self::STATUS_PAID
                ? ($purchase->approved_at ?? now())
                : null;
        });
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'En vérification',
            self::STATUS_PAID => 'Payé et débloqué',
            self::STATUS_REJECTED => 'Paiement refusé',
            self::STATUS_REFUNDED => 'Remboursé',
        ];
    }

    /** @return BelongsTo<FormationModule, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(PaymentCoupon::class, 'coupon_id');
    }
}
