<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FavoriteCollectionItem extends Model
{
    protected $fillable = ['favorite_collection_id', 'favoritable_type', 'favoritable_id'];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(FavoriteCollection::class, 'favorite_collection_id');
    }

    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }
}
