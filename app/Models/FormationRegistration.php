<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $access_expires_at
 */
class FormationRegistration extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_WAITLISTED = 'waitlisted';

    public const PAYMENT_FREE = 'free';

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_REFUNDED = 'refunded';

    public const ATTENDANCE_REGISTERED = 'registered';

    public const ATTENDANCE_ATTENDED = 'attended';

    public const ATTENDANCE_ABSENT = 'absent';

    protected $fillable = [
        'formation_id',
        'user_id',
        'status',
        'payment_status',
        'amount',
        'currency',
        'coupon_id',
        'discount_amount',
        'payment_reference',
        'payment_method',
        'payment_provider',
        'invoice_number',
        'attendance_status',
        'terms_accepted_at',
        'approved_at',
        'cancelled_at',
        'message',
        'registration_details',
        'admin_notes',
        'access_expires_at',
        'access_expiry_reminded_at',
        'in_person_session_reminded_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'payment_status' => self::PAYMENT_FREE,
        'attendance_status' => self::ATTENDANCE_REGISTERED,
        'currency' => 'USD',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'access_expires_at' => 'datetime',
            'access_expiry_reminded_at' => 'datetime',
            'in_person_session_reminded_at' => 'datetime',
            'registration_details' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FormationRegistration $registration): void {
            if (! $registration->isDirty('payment_reference')) {
                return;
            }

            $reference = trim((string) $registration->payment_reference);
            $registration->payment_reference = $reference !== '' ? $reference : null;
            $registration->payment_reference_fingerprint = self::paymentReferenceFingerprint($reference);
        });

        static::creating(function (FormationRegistration $registration): void {
            if (blank($registration->invoice_number) && ((float) ($registration->amount ?? 0) > 0 || $registration->payment_status === self::PAYMENT_PAID)) {
                $registration->invoice_number = 'INV-FRM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }
        });

        static::saved(function (FormationRegistration $registration): void {
            if ($registration->status !== self::STATUS_APPROVED
                && $registration->payment_status !== self::PAYMENT_PAID) {
                return;
            }

            $registration->user?->assignRole(Role::findOrCreate('apprenant', 'web'));
        });
    }

    public static function normalizePaymentReference(?string $reference): ?string
    {
        $normalized = trim((string) $reference);

        return $normalized === '' ? null : mb_strtoupper($normalized);
    }

    public static function paymentReferenceFingerprint(?string $reference): ?string
    {
        $normalized = self::normalizePaymentReference($reference);

        return $normalized === null ? null : hash('sha256', $normalized);
    }

    public static function paymentReferenceIsUsed(string $reference, ?string $exceptRegistrationId = null): bool
    {
        $normalized = self::normalizePaymentReference($reference);

        if ($normalized === null) {
            return false;
        }

        return self::withTrashed()
            ->where(function (Builder $query) use ($normalized): void {
                $query->where('payment_reference_fingerprint', self::paymentReferenceFingerprint($normalized))
                    ->orWhereRaw('LOWER(TRIM(payment_reference)) = ?', [mb_strtolower($normalized)]);
            })
            ->when($exceptRegistrationId !== null, fn (Builder $query): Builder => $query->where('id', '!=', $exceptRegistrationId))
            ->exists();
    }

    /** @return BelongsTo<Formation, $this> */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<FormationCertificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(FormationCertificate::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(PaymentCoupon::class, 'coupon_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveForCapacity(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
        ]);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_WAITLISTED,
        ]);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAccessNotExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $access): void {
            $access->whereNull('access_expires_at')
                ->orWhere('access_expires_at', '>', now());
        });
    }

    /**
     * Limit the query to registrations that currently grant course access.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithActiveAccess(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_APPROVED)
            ->accessNotExpired()
            ->where(function (Builder $access): void {
                $access->where(function (Builder $freeCourse): void {
                    $freeCourse
                        ->whereHas('formation', fn (Builder $formation): Builder => $formation
                            ->where(fn (Builder $price): Builder => $price->whereNull('price')->orWhere('price', '<=', 0)))
                        ->whereIn('payment_status', [self::PAYMENT_FREE, self::PAYMENT_PAID]);
                })->orWhere(function (Builder $paidCourse): void {
                    $paidCourse
                        ->whereHas('formation', fn (Builder $formation): Builder => $formation->where('price', '>', 0))
                        ->where('payment_status', self::PAYMENT_PAID);
                });
            });
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'En attente',
            self::STATUS_APPROVED => 'Approuvée',
            self::STATUS_REJECTED => 'Refusée',
            self::STATUS_CANCELLED => 'Annulée',
            self::STATUS_WAITLISTED => 'Liste d’attente',
        ];
    }

    public static function paymentStatusOptions(): array
    {
        return [
            self::PAYMENT_FREE => 'Gratuite',
            self::PAYMENT_PENDING => 'Paiement en attente',
            self::PAYMENT_PAID => 'Payée',
            self::PAYMENT_FAILED => 'Paiement échoué',
            self::PAYMENT_REFUNDED => 'Remboursée',
        ];
    }

    public static function attendanceStatusOptions(): array
    {
        return [
            self::ATTENDANCE_REGISTERED => 'Inscrit',
            self::ATTENDANCE_ATTENDED => 'Présent',
            self::ATTENDANCE_ABSENT => 'Absent',
        ];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_WAITLISTED,
        ], true);
    }

    public function hasActiveAccess(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->hasEligiblePayment()
            && ! ($this->access_expires_at && $this->access_expires_at->isPast());
    }

    public function hasEligiblePayment(): bool
    {
        $formation = $this->formation;

        if (! $formation) {
            return false;
        }

        return (float) ($formation->price ?? 0) > 0
            ? $this->payment_status === self::PAYMENT_PAID
            : in_array($this->payment_status, [self::PAYMENT_FREE, self::PAYMENT_PAID], true);
    }
}
