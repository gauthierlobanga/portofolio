<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CommunityPostMention extends Pivot
{
    use HasUuids;

    protected $table = 'community_post_mentions';

    public $incrementing = false;

    protected $keyType = 'string';
}
