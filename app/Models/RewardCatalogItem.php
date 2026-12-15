<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RewardCatalogItem extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    public const TYPE_FORMATION_ACCESS = 'formation_access';

    public const TYPE_MODULE_ACCESS = 'module_access';

    public const TYPE_PDF_RESOURCE = 'pdf_resource';

    public const TYPE_DISCOUNT_COUPON = 'discount_coupon';

    public const TYPE_SUBSCRIPTION_DAYS = 'subscription_days';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'reward_type',
        'points_cost',
        'formation_id',
        'formation_module_id',
        'media_id',
        'discount_percent',
        'subscription_days',
        'stock_limit',
        'redeemed_count',
        'badge_label',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'points_cost' => 'integer',
            'media_id' => 'integer',
            'discount_percent' => 'integer',
            'subscription_days' => 'integer',
            'stock_limit' => 'integer',
            'redeemed_count' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_FORMATION_ACCESS => __('Accès formation complète'),
            self::TYPE_MODULE_ACCESS => __('Module payant débloqué'),
            self::TYPE_PDF_RESOURCE => __('Support PDF exclusif'),
            self::TYPE_DISCOUNT_COUPON => __('Coupon de réduction'),
            self::TYPE_SUBSCRIPTION_DAYS => __('Jours d’accès Premium'),
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $stock): void {
                $stock->whereNull('stock_limit')
                    ->orWhereColumn('redeemed_count', '<', 'stock_limit');
            })
            ->orderBy('sort_order');
    }

    public function hasAvailableStock(): bool
    {
        return $this->is_active
            && ($this->stock_limit === null || $this->redeemed_count < $this->stock_limit);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }
}
