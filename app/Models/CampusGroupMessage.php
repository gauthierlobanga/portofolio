<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusGroupMessage extends Model
{
    use HasUuids;

    public const TYPE_TEXT = 'text';

    public const TYPE_POLL = 'poll';

    public const TYPE_EVENT = 'event';

    /** @var list<string> */
    protected $fillable = [
        'campus_group_conversation_id',
        'sender_id',
        'body',
        'type',
        'event_description',
        'event_starts_at',
        'event_ends_at',
        'event_format',
        'event_location',
        'poll_options',
        'poll_option_metadata',
        'poll_mode',
        'poll_required',
        'poll_anonymous',
        'poll_quorum',
        'poll_results_visible_after_close',
        'poll_allows_multiple',
        'poll_closes_at',
        'poll_closed_at',
        'event_meeting_url',
        'event_capacity',
        'event_waitlist',
        'event_reminder_at',
        'media_path',
        'media_mime_type',
        'media_kind',
        'media_transcript',
        'media_size',
        'forwarded_from_message_id',
        'read_at',
        'is_view_once',
        'viewed_at',
        'viewed_by_id',
        'expires_at',
        'deleted_for_everyone_at',
        'reply_to_message_id',
        'edited_at',
        'metadata',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'media_size' => 'integer',
            'is_view_once' => 'boolean',
            'read_at' => 'datetime',
            'viewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'deleted_for_everyone_at' => 'datetime',
            'edited_at' => 'datetime',
            'metadata' => 'array',
            'poll_options' => 'array',
            'poll_option_metadata' => 'array',
            'poll_required' => 'boolean',
            'poll_anonymous' => 'boolean',
            'poll_quorum' => 'integer',
            'poll_results_visible_after_close' => 'boolean',
            'poll_allows_multiple' => 'boolean',
            'poll_closes_at' => 'datetime',
            'poll_closed_at' => 'datetime',
            'event_capacity' => 'integer',
            'event_waitlist' => 'boolean',
            'event_reminder_at' => 'datetime',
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

    public function pollVotes(): HasMany
    {
        return $this->hasMany(CampusGroupMessagePollVote::class, 'campus_group_message_id');
    }

    public function eventResponses(): HasMany
    {
        return $this->hasMany(CampusGroupMessageEventResponse::class, 'campus_group_message_id');
    }

    public function isPollClosed(): bool
    {
        return $this->poll_closed_at !== null
            || ($this->poll_closes_at !== null && $this->poll_closes_at->isPast());
    }
}
