<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 */
class LearningRelease extends Model
{
    use HasUuids;

    public const STAGES = [
        'alpha' => 'Alpha',
        'beta' => 'Bêta',
        'stable' => 'Stable',
        'fix' => 'Correctif',
        'deprecated' => 'Retrait prévu',
    ];

    protected $fillable = [
        'version',
        'stage',
        'title',
        'summary',
        'audiences',
        'rollout_percent',
        'action_url',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'audiences' => 'array',
            'rollout_percent' => 'integer',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return HasMany<LearningReleaseStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(LearningReleaseStep::class)->orderBy('position');
    }

    /** @return HasMany<LearningReleaseUserState, $this> */
    public function userStates(): HasMany
    {
        return $this->hasMany(LearningReleaseUserState::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null
            && $this->published_at->isPast()
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
