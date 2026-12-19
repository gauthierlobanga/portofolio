<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusCohortMember extends Model
{
    use HasUuids;

    protected $fillable = [
        'campus_cohort_id',
        'user_id',
        'role',
        'status',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(CampusCohort::class, 'campus_cohort_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
