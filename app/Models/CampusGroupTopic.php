<?php

namespace App\Models;

use Database\Factories\CampusGroupTopicFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusGroupTopic extends Model
{
    /** @use HasFactory<CampusGroupTopicFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['campus_group_id', 'name', 'sort_order'];

    /** @return BelongsTo<CampusGroup, $this> */
    public function campusGroup(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    /** @return HasMany<CommunityPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'campus_group_topic_id');
    }
}
