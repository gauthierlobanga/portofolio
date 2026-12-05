<?php

namespace App\Models;

use App\Traits\HasComments;
use Database\Factories\CommunityPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityPost extends Model
{
    /** @use HasFactory<CommunityPostFactory> */
    use HasComments, HasFactory, HasUuids, SoftDeletes;

    public const CATEGORY_DISCUSSION = 'discussion';

    public const CATEGORY_SHOWCASE = 'showcase';

    public const CATEGORY_HELP = 'entraide';

    public const CATEGORY_RESOURCE = 'ressource';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'formation_id',
        'category',
        'title',
        'body',
        'tags',
        'is_pinned',
        'likes_count',
        'comments_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_pinned' => 'boolean',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_DISCUSSION => __('Discussion'),
            self::CATEGORY_SHOWCASE => __('Projet & Showcase'),
            self::CATEGORY_HELP => __('Entraide'),
            self::CATEGORY_RESOURCE => __('Ressource'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_post_likes', 'community_post_id', 'user_id')
            ->using(CommunityPostLike::class)
            ->withTimestamps();
    }

    public function isLikedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('id', $user->getKey());
        }

        return $this->likes()->where('users.id', $user->getKey())->exists();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }
}
