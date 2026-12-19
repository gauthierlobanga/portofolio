<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearnerPortfolioEntry extends Model
{
    use HasUuids;

    protected $fillable = [
        'learner_portfolio_id',
        'entry_type',
        'title',
        'description',
        'url',
        'metadata',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(LearnerPortfolio::class, 'learner_portfolio_id');
    }
}
