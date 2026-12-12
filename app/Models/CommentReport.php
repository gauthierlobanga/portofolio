<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentReport extends Model
{
    use HasFactory;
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

    protected $table = 'comment_reports';

    protected $fillable = [
        'comment_id',
        'formation_question_id',
        'formation_question_reply_id',
        'community_post_id',
        'user_id',
        'reason',
        'details',
        'status',
        'moderated_by',
        'moderated_at',
        'resolution_note',
    ];

    protected $casts = [
        'status' => 'string',
        'moderated_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    /**
     * comment.
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class)->withTrashed();
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(FormationQuestion::class, 'formation_question_id');
    }

    public function reply(): BelongsTo
    {
        return $this->belongsTo(FormationQuestionReply::class, 'formation_question_reply_id');
    }

    public function communityPost(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id')->withTrashed();
    }

    /**
     * user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function getReportedContentAttribute(): string
    {
        if ($this->comment) {
            return 'Commentaire : '.$this->comment->content;
        }

        if ($this->question) {
            return 'Question : '.$this->question->title;
        }

        if ($this->reply) {
            return 'Réponse : '.$this->reply->body;
        }

        if ($this->communityPost) {
            return 'Publication : '.$this->communityPost->title;
        }

        return 'Contenu supprimé';
    }

    public function getReportedContentTypeAttribute(): string
    {
        return match (true) {
            $this->comment !== null => 'Commentaire',
            $this->question !== null => 'Question de formation',
            $this->reply !== null => 'Réponse à une question',
            $this->communityPost !== null => 'Publication communautaire',
            default => 'Contenu supprimé',
        };
    }

    public function hasHiddenContent(): bool
    {
        if ($this->comment) {
            return $this->comment->trashed();
        }

        if ($this->communityPost) {
            return $this->communityPost->trashed();
        }

        return (bool) ($this->question?->is_hidden ?? $this->reply?->is_hidden ?? false);
    }
}
