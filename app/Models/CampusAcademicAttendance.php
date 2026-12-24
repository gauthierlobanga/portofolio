<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusAcademicAttendance extends Model
{
    use HasUuids;

    protected $table = 'campus_academic_attendance';

    protected $fillable = [
        'campus_academic_session_id',
        'user_id',
        'status',
        'checked_in_at',
        'checkin_method',
        'justification',
        'justified_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'justified_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CampusAcademicSession::class, 'campus_academic_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
