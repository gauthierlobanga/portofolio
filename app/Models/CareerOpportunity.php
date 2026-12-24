<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareerOpportunity extends Model
{
    use HasUuids;

    protected $fillable = [
        'created_by',
        'title',
        'company',
        'type',
        'description',
        'location',
        'apply_url',
        'required_skills',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'required_skills' => 'array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CareerOpportunityApplication::class);
    }
}
