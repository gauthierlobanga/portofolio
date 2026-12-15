<?php

use App\Actions\Comments\FindPublicCommentTarget;
use App\Models\Comment;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Comment $comment;

    #[Locked]
    public string $commentableType;

    #[Locked]
    public string $commentableId;

    public $replyContent = '';

    public $showReplyForm = false;

    public $isAuthor = false;

    public function mount(Comment $comment, string $commentableType, string $commentableId): void
    {
        $type = str_replace('\\\\', '\\', $commentableType);
        $target = app(FindPublicCommentTarget::class)->execute($type, $commentableId);

        abort_unless(
            $target
                && $comment->status === Comment::STATUS_APPROVED
                && $comment->commentable_type === $type
                && $comment->commentable_id === $commentableId,
            404,
        );

        $this->comment = $comment->load('user.media', 'approvedReplies.user.media');
        $this->commentableType = $type;
        $this->commentableId = $commentableId;
        $this->isAuthor = Auth::check() && Auth::id() === $comment->user_id;

    }

    public function like(): void
    {
        if (! Auth::check() || $this->comment->status !== Comment::STATUS_APPROVED) {
            return;
        }
        $this->comment->toggleLike(Auth::user());
        $this->comment->refresh();
    }

    public function addReply(): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || ! $user->hasVerifiedEmail()) {
            return;
        }

        $this->validate([
            'replyContent' => ['required', 'string', 'max:5000'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['replyContent' => $this->replyContent]);

        $type = str_replace('\\\\', '\\', $this->commentableType);
        abort_unless(
            $this->comment->commentable_type === $type
                && $this->comment->commentable_id === $this->commentableId
                && $this->comment->status === Comment::STATUS_APPROVED,
            404,
        );

        $model = app(FindPublicCommentTarget::class)->execute($type, $this->commentableId);
        if (! $model) {
            return;
        }

        $rateLimitKey = 'comment-reply:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 6)) {
            $this->addError('replyContent', __('Vous avez atteint la limite de réponses. Réessayez dans une heure.'));

            return;
        }

        try {
            $model->addComment($user, $this->replyContent, $this->comment);
            RateLimiter::hit($rateLimitKey, 3600);
            $this->replyContent = '';
            $this->showReplyForm = false;
            $this->comment->refresh();
        } catch (Exception $e) {
            Log::error('Reply error: '.$e->getMessage());
        }
    }
};
