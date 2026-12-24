<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusAcademicSession extends Model
{
    use HasUuids;

    protected $fillable = [
        'campus_cohort_id',
        'campus_group_id',
        'formation_id',
        'trainer_id',
        'title',
        'description',
        'type',
        'modality',
        'location',
        'meeting_url',
        'starts_at',
        'ends_at',
        'attendance_locked_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'attendance_locked_at' => 'datetime',
        ];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(CampusCohort::class, 'campus_cohort_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(CampusAcademicAttendance::class);
    }
}
