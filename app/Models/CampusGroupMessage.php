<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusGroupMessage extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_conversation_id',
        'sender_id',
        'body',
        'media_path',
        'media_mime_type',
        'media_size',
        'read_at',
        'is_view_once',
        'viewed_at',
        'viewed_by_id',
        'expires_at',
        'deleted_for_everyone_at',
        'reply_to_message_id',
        'edited_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'media_size' => 'integer',
            'is_view_once' => 'boolean',
            'read_at' => 'datetime',
            'viewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'deleted_for_everyone_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(CampusGroupConversation::class, 'campus_group_conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function viewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewed_by_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }
}
