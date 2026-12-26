<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningReleaseUserState extends Model
{
    use HasUuids;

    public const STATUS_NEW = 'new';

    public const STATUS_STARTED = 'started';

    public const STATUS_DONE = 'done';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'user_id',
        'learning_release_id',
        'status',
        'current_step',
        'snoozes',
        'feedback',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'snoozes' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LearningRelease, $this> */
    public function release(): BelongsTo
    {
        return $this->belongsTo(LearningRelease::class, 'learning_release_id');
    }
}
