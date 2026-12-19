<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusMessageState extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_message_id',
        'user_id',
        'pinned_at',
        'archived_at',
        'deleted_at',
        'last_read_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pinned_at' => 'datetime',
            'archived_at' => 'datetime',
            'deleted_at' => 'datetime',
            'last_read_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(CampusGroupMessage::class, 'campus_group_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
