<?php

namespace App\Models;

use Database\Factories\PostRevisionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostRevision extends Model
{
    /** @use HasFactory<PostRevisionFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'post_id',
        'editor_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'metadata',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'excerpt' => 'array',
            'content' => 'array',
            'metadata' => 'array',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}
