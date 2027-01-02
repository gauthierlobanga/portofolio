<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ExamRetakePurchase extends Model
{
    use HasUuids;

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public function cancelPending(string $status): void
    {
        if (! in_array($status, ['failed', 'rejected'], true)) {
            throw new \InvalidArgumentException('Statut d’annulation invalide.');
        }

        DB::transaction(function () use ($status): void {
            $purchase = self::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            if ($purchase->status !== self::PENDING) {
                return;
            }

            $purchase->update(['status' => $status]);
            if ($purchase->coupon_id !== null) {
                PaymentCoupon::query()->whereKey($purchase->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            }
        }, attempts: 3);
    }

    protected $fillable = [
        'user_id', 'assessment_id', 'coupon_id', 'attempt_id', 'amount',
        'discount_amount', 'currency', 'status', 'stripe_session_id', 'paid_at',
        'payment_method', 'payment_reference', 'stripe_checkout_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Assessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /** @return BelongsTo<UserAssessmentAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(UserAssessmentAttempt::class, 'attempt_id');
    }
}
