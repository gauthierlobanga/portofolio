<?php

namespace App\Models;

use Database\Factories\FormationModulePurchaseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'payment_reference',
        'terms_accepted_at',
        'approved_at',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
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

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
