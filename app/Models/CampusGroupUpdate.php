<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusGroupUpdate extends Model
{
    use HasUuids;

    public const TYPE_ANNOUNCEMENT = 'announcement';

    public const TYPE_EVENT = 'event';

    /** @var list<string> */
    protected $fillable = [
        'campus_group_id',
        'author_id',
        'type',
        'title',
        'body',
        'cover_path',
        'event_starts_at',
        'event_ends_at',
        'event_format',
        'event_location',
        'invite_all_members',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'invite_all_members' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function coverUrl(): ?string
    {
        return filled($this->cover_path)
            ? route('campus.groups.assets', ['group' => $this->campus_group_id, 'asset' => 'event-'.$this->getKey()])
            : null;
    }
}
