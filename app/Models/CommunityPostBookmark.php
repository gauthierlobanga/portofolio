<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CommunityPostBookmark extends Pivot
{
    use HasUuids;

    protected $table = 'community_post_bookmarks';

    public $incrementing = false;

    protected $keyType = 'string';
}
