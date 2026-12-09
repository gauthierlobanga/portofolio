<?php

namespace App\Models;

use Database\Factories\CampusMeetingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusMeeting extends Model
{
    /** @use HasFactory<CampusMeetingFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = [
        'student_id',
        'trainer_id',
        'campus_project_id',
        'topic',
        'modality',
        'requested_at',
        'starts_at',
        'status',
        'meeting_url',
        'student_note',
        'trainer_note',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'starts_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CampusProject::class, 'campus_project_id');
    }
}
