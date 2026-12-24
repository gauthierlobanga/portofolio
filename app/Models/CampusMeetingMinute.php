<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusMeetingMinute extends Model
{
    use HasUuids;

    protected $fillable = [
        'campus_meeting_id',
        'author_id',
        'summary',
        'decisions',
        'next_steps',
        'published',
    ];

    protected function casts(): array
    {
        return [
            'decisions' => 'array',
            'next_steps' => 'array',
            'published' => 'boolean',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(CampusMeeting::class, 'campus_meeting_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
