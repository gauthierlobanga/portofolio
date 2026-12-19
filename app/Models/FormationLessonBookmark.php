<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormationLessonBookmark extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'formation_lesson_id',
        'position_seconds',
        'label',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(FormationLesson::class, 'formation_lesson_id');
    }
}
