<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FavoriteCollectionItem extends Model
{
    protected $fillable = ['favorite_collection_id', 'favoritable_type', 'favoritable_id'];

    /** @return BelongsTo<FavoriteCollection, $this> */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(FavoriteCollection::class, 'favorite_collection_id');
    }

    /** @return MorphTo<Model, $this> */
    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }
}
