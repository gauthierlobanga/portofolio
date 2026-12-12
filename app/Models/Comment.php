<?php

namespace App\Models;

use App\Services\CommunityContentModerator;
use App\Services\CommunityMentionResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory, SoftDeletes;

    use HasUuids;

    /**
     * Indique que les clés primaires sont de type string (UUID)
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indique que les clés primaires ne sont pas auto-incrémentées
     *
     * @var bool
     */
    public $incrementing = false;

    protected $table = 'comments';

    protected $fillable = [
        'commentable_type', 'commentable_id', 'user_id', 'parent_id',
        'content', 'metadata', 'status',
        'likes_count', 'dislikes_count', 'replies_count', 'reports_count',
        'ip_address', 'user_agent', 'approved_at', 'edited_at',
    ];

    protected $appends = ['content_html', 'time_ago'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'likes_count' => 'integer',
            'dislikes_count' => 'integer',
            'replies_count' => 'integer',
            'reports_count' => 'integer',
            'approved_at' => 'datetime',
            'edited_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_APPROVED = 'approved';

    public const string STATUS_SPAM = 'spam';

    public const string STATUS_TRASHED = 'trashed';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING => 'En attente',
            self::STATUS_APPROVED => 'Approuvé',
            self::STATUS_SPAM => 'Spam',
            self::STATUS_TRASHED => 'Corbeille',
        ];
    }

    // ========== RELATIONS ==========

    /**
     * commentable.
     */
    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * parent.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * replies.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * approvedReplies.
     */
    public function approvedReplies(): HasMany
    {
        return $this->replies()->where('status', self::STATUS_APPROVED);
    }

    /**
     * likes.
     */
    public function likes(): HasMany
    {
        return $this->hasMany(CommentLike::class);
    }

    /**
     * reports.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }

    /**
     * mentions.
     */
    public function mentions(): HasMany
    {
        return $this->hasMany(CommentMention::class);
    }

    /**
     * mentionedUsers.
     */
    public function mentionedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'comment_mentions', 'comment_id', 'user_id')
            ->withTimestamps();
    }

    // ========== ACCESSORS ==========

    /**
     * getContentHtmlAttribute.
     */
    public function getContentHtmlAttribute(): string
    {
        $content = preg_replace_callback('/@(\w+)/', function ($matches) {
            $user = User::where('name', $matches[1])->first();
            if ($user) {
                return '<a href="/profile/'.$user->id.'" class="text-primary hover:underline">@'.$matches[1].'</a>';
            }

            return '@'.$matches[1];
        }, e($this->content));

        $content = preg_replace(
            '/(https?:\/\/[^\s<>]+?)(?=[.,!?;:)]*(?:\s|$))/i',
            '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">$1</a>',
            $content
        );

        return nl2br($content);
    }

    /**
     * getExcerptAttribute.
     */
    public function getExcerptAttribute(): string
    {
        return Str::limit(strip_tags($this->content_html), 150);
    }

    /**
     * getTimeAgoAttribute.
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->created_at?->diffForHumans() ?? 'date inconnue';
    }

    // ========== SCOPES ==========

    /**
     * scopeApproved.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * scopePending.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * scopeSpam.
     */
    public function scopeSpam(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SPAM);
    }

    /**
     * scopeForModel.
     */
    public function scopeForModel(Builder $query, Model $model): Builder
    {
        return $query->where('commentable_type', get_class($model))
            ->where('commentable_id', $model->getKey());
    }

    /**
     * scopeParents.
     */
    public function scopeParents(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * scopeRecent.
     */
    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * scopeMostLiked.
     */
    public function scopeMostLiked(Builder $query): Builder
    {
        return $query->orderBy('likes_count', 'desc');
    }

    // ========== MÉTHODES MÉTIER ==========

    /**
     * approve.
     */
    public function approve(): void
    {
        $this->status = self::STATUS_APPROVED;
        $this->approved_at = now();
        $this->save();

        // Notifier l'auteur du commentaire
        // event(new CommentApproved($this));
    }

    /**
     * markAsSpam.
     */
    public function markAsSpam(): void
    {
        $this->status = self::STATUS_SPAM;
        $this->save();
    }

    /**
     * trash.
     */
    public function trash(): void
    {
        $this->status = self::STATUS_TRASHED;
        $this->save();
    }

    /**
     * edit.
     */
    public function edit(string $newContent): void
    {
        $this->content = $newContent;
        $this->edited_at = now();
        $this->save();

        // Détecter les mentions
        $this->detectMentions();
    }

    /**
     * incrementLikes.
     */
    public function incrementLikes(): void
    {
        $this->increment('likes_count');
    }

    /**
     * decrementLikes.
     */
    public function decrementLikes(): void
    {
        $this->decrement('likes_count');
    }

    /**
     * incrementDislikes.
     */
    public function incrementDislikes(): void
    {
        $this->increment('dislikes_count');
    }

    /**
     * decrementDislikes.
     */
    public function decrementDislikes(): void
    {
        $this->decrement('dislikes_count');
    }

    /**
     * incrementReplies.
     */
    public function incrementReplies(): void
    {
        $this->increment('replies_count');
    }

    /**
     * decrementReplies.
     */
    public function decrementReplies(): void
    {
        $this->decrement('replies_count');
    }

    /**
     * hasUserLiked.
     */
    public function hasUserLiked(User $user): bool
    {
        return $this->likes()
            ->where('user_id', $user->id)
            ->where('type', 'like')
            ->exists();
    }

    /**
     * hasUserDisliked.
     */
    public function hasUserDisliked(User $user): bool
    {
        return $this->likes()
            ->where('user_id', $user->id)
            ->where('type', 'dislike')
            ->exists();
    }

    /**
     * toggleLike.
     */
    public function toggleLike(User $user): array
    {
        $existing = $this->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            if ($existing->type === 'like') {
                $existing->delete();
                $this->decrementLikes();

                return ['action' => 'removed', 'type' => 'like'];
            } else {
                $existing->delete();
                $this->decrementDislikes();

                $this->likes()->create([
                    'user_id' => $user->id,
                    'type' => 'like',
                ]);
                $this->incrementLikes();

                return ['action' => 'changed', 'from' => 'dislike', 'to' => 'like'];
            }
        } else {
            $this->likes()->create([
                'user_id' => $user->id,
                'type' => 'like',
            ]);
            $this->incrementLikes();

            return ['action' => 'added', 'type' => 'like'];
        }
    }

    /**
     * toggleDislike.
     */
    public function toggleDislike(User $user): array
    {
        $existing = $this->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            if ($existing->type === 'dislike') {
                $existing->delete();
                $this->decrementDislikes();

                return ['action' => 'removed', 'type' => 'dislike'];
            } else {
                $existing->delete();
                $this->decrementLikes();

                $this->likes()->create([
                    'user_id' => $user->id,
                    'type' => 'dislike',
                ]);
                $this->incrementDislikes();

                return ['action' => 'changed', 'from' => 'like', 'to' => 'dislike'];
            }
        } else {
            $this->likes()->create([
                'user_id' => $user->id,
                'type' => 'dislike',
            ]);
            $this->incrementDislikes();

            return ['action' => 'added', 'type' => 'dislike'];
        }
    }

    /**
     * detectMentions.
     */
    public function detectMentions(): void
    {
        $users = app(CommunityMentionResolver::class)->resolveUsers($this->content);

        $this->mentions()->delete();

        foreach ($users as $user) {
            $this->mentions()->create([
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * report.
     */
    public function report(User $user, string $reason, ?string $details = null): CommentReport
    {
        $report = $this->reports()->create([
            'user_id' => $user->id,
            'reason' => $reason,
            'details' => $details,
        ]);

        $this->increment('reports_count');

        return $report;
    }

    // ========== CRÉATION ==========

    public static function createComment(
        Model $model,
        User $user,
        string $content,
        ?Comment $parent = null
    ): self {
        $comment = self::create([
            'commentable_type' => get_class($model),
            'commentable_id' => $model->getKey(),
            'user_id' => $user->id,
            'parent_id' => $parent?->id,
            'content' => $content,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'status' => config('comments.auto_approve', false) ? self::STATUS_APPROVED : self::STATUS_PENDING,
        ]);

        // Détecter les mentions
        $comment->detectMentions();

        // Incrémenter le compteur de réponses sur le parent
        if ($parent) {
            $parent->incrementReplies();
        }

        return $comment;
    }

    // ========== BOOT ==========

    protected static function boot()
    {
        parent::boot();

        static::created(function (self $comment): void {
            app(CommunityContentModerator::class)->inspect($comment);
        });

        static::updated(function (self $comment): void {
            if ($comment->wasChanged('content')) {
                app(CommunityContentModerator::class)->inspect($comment);
            }
        });

        static::deleting(function ($comment) {
            // Supprimer les likes associés
            $comment->likes()->delete();

            // Conserver les signalements pour l’audit tant que le commentaire peut être restauré.
            if ($comment->isForceDeleting()) {
                $comment->reports()->delete();
            }

            // Supprimer les mentions associées
            $comment->mentions()->delete();

            // Mettre à jour le compteur du parent
            if ($comment->parent_id) {
                // Utiliser query() pour éviter l'appel de méthode
                self::where('id', $comment->parent_id)->decrement('replies_count');
            }
        });
    }
}
