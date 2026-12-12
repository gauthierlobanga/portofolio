<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CommunityModerationAlert extends Model
{
    use HasUuids;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_RESOLVED = 'resolved';

    public const string STATUS_DISMISSED = 'dismissed';

    /** @var list<string> */
    protected $fillable = [
        'community_moderation_rule_id',
        'content_type',
        'content_id',
        'author_id',
        'moderated_by',
        'matched_term',
        'status',
        'moderated_at',
        'resolution_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'moderated_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function content(): MorphTo
    {
        return $this->morphTo();
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(CommunityModerationRule::class, 'community_moderation_rule_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }
}
