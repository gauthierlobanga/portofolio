<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $locale
 * @property array<string, mixed> $data
 * @property string $status
 * @property \DateTimeInterface|null $published_at
 */
class LocalizedContentTranslation extends Model
{
    use HasUuids;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'locale',
        'data',
        'status',
        'translated_by',
        'published_at',
    ];

    protected $hidden = [
        'translatable_type',
        'translatable_id',
        'translated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $translation): void {
            if ($translation->status === self::STATUS_PUBLISHED) {
                $translation->published_at ??= now();
            } else {
                $translation->published_at = null;
            }

            if (auth()->check()) {
                $translation->translated_by = (string) auth()->id();
            }
        });
    }

    /** @return MorphTo<Model, $this> */
    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function translator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'translated_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at');
    }
}
