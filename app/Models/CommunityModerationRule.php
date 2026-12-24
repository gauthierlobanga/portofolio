<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityModerationRule extends Model
{
    use HasUuids;

    public const string TYPE_PHRASES = 'phrases';

    public const string TYPE_EXCESSIVE_LINKS = 'excessive_links';

    public const string TYPE_PERSONAL_DATA = 'personal_data';

    public const string SCOPE_ALL = 'all';

    public const string SCOPE_POSTS = 'posts';

    public const string SCOPE_COMMENTS = 'comments';

    /** @var list<string> */
    protected $fillable = [
        'created_by',
        'name',
        'description',
        'trigger_type',
        'trigger_terms',
        'applies_to',
        'threshold',
        'is_active',
        'is_system',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'trigger_terms' => 'array',
            'threshold' => 'integer',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /** @return array<string, string> */
    public static function triggerTypeOptions(): array
    {
        return [
            self::TYPE_PHRASES => __('Expressions interdites'),
            self::TYPE_EXCESSIVE_LINKS => __('Liens multiples'),
            self::TYPE_PERSONAL_DATA => __('Coordonnées personnelles'),
        ];
    }

    /** @return array<string, string> */
    public static function scopeOptions(): array
    {
        return [
            self::SCOPE_ALL => __('Publications et commentaires'),
            self::SCOPE_POSTS => __('Publications'),
            self::SCOPE_COMMENTS => __('Commentaires'),
        ];
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(CommunityModerationAlert::class);
    }
}
