<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusGroupMessagePollVote extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_message_id',
        'user_id',
        'option_index',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'option_index' => 'integer',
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
