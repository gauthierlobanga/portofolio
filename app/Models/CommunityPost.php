<?php

namespace App\Models;

use App\Services\CommunityContentModerator;
use App\Services\CommunityMentionResolver;
use App\Traits\HasComments;
use Database\Factories\CommunityPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class CommunityPost extends Model
{
    /** @use HasFactory<CommunityPostFactory> */
    use HasComments, HasFactory, HasUuids, SoftDeletes;

    public const CATEGORY_DISCUSSION = 'discussion';

    public const CATEGORY_SHOWCASE = 'showcase';

    public const CATEGORY_HELP = 'entraide';

    public const CATEGORY_RESOURCE = 'ressource';

    /** @var list<string> */
    public const REACTION_EMOJIS = [
        '👍',
        '❤️',
        '🔥',
        '🚀',
        '💡',
        '👏',
        '🎉',
        '🤯',
        '👌',
        '🙏',
        '😍',
        '👏',
        '🫡',
        '⭐',
        '💯',
        '✅',
    ];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'formation_id',
        'campus_group_id',
        'campus_group_topic_id',
        'category',
        'title',
        'body',
        'tags',
        'resource_url',
        'poll_question',
        'poll_options',
        'is_pinned',
        'is_solved',
        'solution_comment_id',
        'is_locked',
        'likes_count',
        'comments_count',
        'views_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'poll_options' => 'array',
            'is_pinned' => 'boolean',
            'is_solved' => 'boolean',
            'is_locked' => 'boolean',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $post): void {
            app(CommunityContentModerator::class)->inspect($post);
        });

        static::updated(function (self $post): void {
            if ($post->wasChanged(['title', 'body'])) {
                app(CommunityContentModerator::class)->inspect($post);
            }
        });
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

    public function campusGroup(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    /** @return BelongsTo<CampusGroupTopic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(CampusGroupTopic::class, 'campus_group_topic_id');
    }

    public function solutionComment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'solution_comment_id');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_post_likes', 'community_post_id', 'user_id')
            ->using(CommunityPostLike::class)
            ->withTimestamps();
    }

    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_post_bookmarks', 'community_post_id', 'user_id')
            ->using(CommunityPostBookmark::class)
            ->withTimestamps();
    }

    public function pollVotes(): HasMany
    {
        return $this->hasMany(CommunityPostPollVote::class, 'community_post_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class, 'community_post_id');
    }

    public function mentionedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_post_mentions', 'community_post_id', 'user_id')
            ->using(CommunityPostMention::class)
            ->withTimestamps();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityPostReaction::class, 'community_post_id');
    }

    /**
     * @param  array<int, string>  $explicitUserIds
     * @return Collection<int, User>
     */
    public function syncMentions(array $explicitUserIds = []): Collection
    {
        $users = app(CommunityMentionResolver::class)->resolveUsers($this->body, $explicitUserIds);

        $this->mentionedUsers()->sync($users->pluck('id')->all());

        return $users;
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

    public function isBookmarkedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('bookmarks')) {
            return $this->bookmarks->contains('id', $user->getKey());
        }

        return $this->bookmarks()->where('users.id', $user->getKey())->exists();
    }

    public function hasPoll(): bool
    {
        return filled($this->poll_question)
            && is_array($this->poll_options)
            && count($this->poll_options) >= 2;
    }

    public function safeResourceUrl(): ?string
    {
        $url = trim((string) $this->resource_url);
        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSolved(Builder $query): Builder
    {
        return $query->where('is_solved', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUnsolved(Builder $query): Builder
    {
        return $query->where('is_solved', false);
    }
}
