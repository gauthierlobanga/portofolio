<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusCohort extends Model
{
    use HasUuids;

    protected $fillable = [
        'campus_group_id',
        'name',
        'academic_year',
        'semester',
        'description',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CampusCohortMember::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CampusAcademicSession::class);
    }
}
