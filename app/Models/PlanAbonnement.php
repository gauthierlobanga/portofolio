<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanAbonnement extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids, SoftDeletes;

    public const CYCLE_MONTHLY = 'monthly';

    public const CYCLE_SEMIANNUAL = 'semiannual';

    public const CYCLE_YEARLY = 'yearly';

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'billing_cycle',
        'price',
        'currency',
        'discount_percent',
        'badge_label',
        'features',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_percent' => 'integer',
            'features' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function billingCycleOptions(): array
    {
        return [
            self::CYCLE_MONTHLY => __('Mensuel (30 jours)'),
            self::CYCLE_SEMIANNUAL => __('Semestriel (180 jours)'),
            self::CYCLE_YEARLY => __('Annuel (365 jours)'),
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class, 'plan_abonnement_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function durationDays(): int
    {
        return match ($this->billing_cycle) {
            self::CYCLE_SEMIANNUAL => 180,
            self::CYCLE_YEARLY => 365,
            default => 30,
        };
    }

    public function cycleLabel(): string
    {
        return match ($this->billing_cycle) {
            self::CYCLE_SEMIANNUAL => __('6 mois'),
            self::CYCLE_YEARLY => __('an'),
            default => __('mois'),
        };
    }
}
