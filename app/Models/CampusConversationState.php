<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusConversationState extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_conversation_id',
        'user_id',
        'pinned_at',
        'archived_at',
        'folder',
        'draft_body',
        'notifications_enabled',
        'presence_visible',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pinned_at' => 'datetime',
            'archived_at' => 'datetime',
            'notifications_enabled' => 'boolean',
            'presence_visible' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(CampusGroupConversation::class, 'campus_group_conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
