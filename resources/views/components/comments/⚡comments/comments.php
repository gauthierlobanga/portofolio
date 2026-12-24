<?php

use App\Actions\Comments\FindPublicCommentTarget;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
use App\Support\SearchTerm;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $commentableType;

    #[Locked]
    public string $commentableId;

    public $newComment = '';

    public int $rating = 5;

    public string $ratingFilter = 'all';

    public string $sortBy = 'recent';

    public string $search = '';

    public $comments = [];

    public float $averageRating = 0;

    public int $ratedCommentsCount = 0;

    protected function rules(): array
    {
        return [
            'newComment' => ['required', 'string', 'min:1', 'max:5000'],
            'rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    public function mount(string $commentableType, string $commentableId): void
    {
        $this->commentableType = $commentableType;
        $this->commentableId = $commentableId;
        $this->loadComments();
    }

    public function updated(string $propertyName): void
    {
        if (in_array($propertyName, ['newComment', 'rating'], true)) {
            $this->validateOnly($propertyName);
        }
    }

    public function loadComments(): void
    {
        $this->authorizeCommentTarget();

        $type = str_replace('\\\\', '\\', $this->commentableType);
        $this->comments = Comment::where('commentable_type', $type)
            ->where('commentable_id', $this->commentableId)
            ->whereNull('parent_id')
            ->with(['user.media', 'approvedReplies.user.media'])
            ->approved()
            ->orderBy('created_at', 'desc')
            ->get();

        $ratings = $this->comments
            ->pluck('metadata.rating')
            ->filter(fn (mixed $rating): bool => is_numeric($rating) && (int) $rating >= 1 && (int) $rating <= 5);

        $this->ratedCommentsCount = $ratings->count();
        $this->averageRating = $ratings->isNotEmpty() ? round((float) $ratings->avg(), 1) : 0;
    }

    #[Computed]
    public function ratingBreakdown(): array
    {
        $total = max(1, $this->ratedCommentsCount);
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($this->comments as $comment) {
            $value = data_get($comment->metadata, 'rating');
            if (is_numeric($value)) {
                $star = max(1, min(5, (int) $value));
                $counts[$star]++;
            }
        }

        $breakdown = [];
        foreach ($counts as $star => $count) {
            $breakdown[$star] = [
                'star' => $star,
                'count' => $count,
                'percentage' => $this->ratedCommentsCount > 0 ? (int) round(($count / $total) * 100) : 0,
            ];
        }

        return $breakdown;
    }

    #[Computed]
    public function recommendationRate(): int
    {
        if ($this->ratedCommentsCount === 0) {
            return 0;
        }

        $positiveCount = ($this->ratingBreakdown[5]['count'] ?? 0) + ($this->ratingBreakdown[4]['count'] ?? 0);

        return (int) round(($positiveCount / $this->ratedCommentsCount) * 100);
    }

    #[Computed]
    public function filteredComments(): Collection
    {
        $items = collect($this->comments);

        if ($this->ratingFilter !== 'all') {
            if ($this->ratingFilter === 'low') {
                $items = $items->filter(fn (Comment $comment): bool => is_numeric(data_get($comment->metadata, 'rating')) && (int) data_get($comment->metadata, 'rating') <= 2);
            } else {
                $targetStar = (int) $this->ratingFilter;
                $items = $items->filter(fn (Comment $comment): bool => (int) data_get($comment->metadata, 'rating') === $targetStar);
            }
        }

        $needle = mb_strtolower(SearchTerm::normalize($this->search));
        if ($needle !== '') {
            $items = $items->filter(function (Comment $comment) use ($needle): bool {
                $author = mb_strtolower((string) ($comment->user?->name ?? ''));
                $body = mb_strtolower(strip_tags((string) $comment->content_html));

                return str_contains($author, $needle) || str_contains($body, $needle);
            });
        }

        return match ($this->sortBy) {
            'helpful' => $items->sortByDesc(fn (Comment $comment): int => (int) ($comment->likes_count ?? 0))->values(),
            'highest' => $items->sortByDesc(fn (Comment $comment): int => (int) (data_get($comment->metadata, 'rating') ?? 0))->values(),
            default => $items->values(),
        };
    }

    public function setRatingFilter(string $filter): void
    {
        $this->ratingFilter = $this->ratingFilter === $filter ? 'all' : $filter;
    }

    public function resetFilters(): void
    {
        $this->ratingFilter = 'all';
        $this->sortBy = 'recent';
        $this->search = '';
    }

    public function addComment(): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->is_active || ! $user->hasVerifiedEmail()) {
            Flux::toast(variant: 'warning', text: 'Veuillez vous connecter pour poster un commentaire.');

            return;
        }

        $this->authorizeCommentTarget(forWrite: true);
        $this->validate();
        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['newComment' => $this->newComment]);
        $rateLimitKey = 'comment-create:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 6)) {
            $this->addError('newComment', __('Vous avez atteint la limite de commentaires. Réessayez dans une heure.'));

            return;
        }

        $type = str_replace('\\\\', '\\', $this->commentableType);
        $model = app(FindPublicCommentTarget::class)->execute($type, $this->commentableId);
        if (! $model) {
            return;
        }

        $comment = $model->addComment($user, $this->newComment);
        $comment->update(['metadata' => ['rating' => $this->rating]]);
        RateLimiter::hit($rateLimitKey, 3600);
        $this->newComment = '';
        $this->rating = 5;
        $this->loadComments();
        unset($this->ratingBreakdown, $this->recommendationRate, $this->filteredComments);

        Flux::toast(variant: 'success', text: 'Commentaire publié avec succès.');
    }

    private function authorizeCommentTarget(bool $forWrite = false): void
    {
        $type = str_replace('\\\\', '\\', $this->commentableType);
        if ($type !== CommunityPost::class) {
            return;
        }

        $post = CommunityPost::query()->with('campusGroup')->findOrFail($this->commentableId);
        $group = $post->campusGroup;
        if ($group === null) {
            return;
        }

        $user = Auth::user();
        abort_unless($group->canBeViewedBy($user), 404);

        if ($forWrite) {
            abort_unless(
                $user instanceof User && ($group->canManage($user) || $group->hasActiveMember($user)),
                403,
            );
        }
    }
};
