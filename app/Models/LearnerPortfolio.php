<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearnerPortfolio extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'slug',
        'headline',
        'bio',
        'is_public',
        'career_ready',
        'career_ready_at',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'career_ready' => 'boolean',
            'career_ready_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LearnerPortfolioEntry::class);
    }
}
