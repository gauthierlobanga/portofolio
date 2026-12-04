<?php

use App\Actions\Comments\FindPublicCommentTarget;
use App\Models\Comment;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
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
        // Validation en temps réel pour la propriété modifiée
        $this->validateOnly($propertyName);
    }

    public function loadComments(): void
    {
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

    public function addComment(): void
    {
        if (! Auth::check()) {
            // envoyer un toast FluxUI côté serveur pour inviter à se connecter
            Flux::toast(variant: 'warning', text: 'Veuillez vous connecter pour poster un commentaire.');

            return;
        }

        // Valider côté serveur (empêche soumission d'un champ vide et envoie erreurs Livewire)
        $this->validate();

        $type = str_replace('\\\\', '\\', $this->commentableType);
        $model = app(FindPublicCommentTarget::class)->execute($type, $this->commentableId);
        if (! $model) {
            return;
        }

        $comment = $model->addComment(Auth::user(), $this->newComment);
        $comment->update(['metadata' => ['rating' => $this->rating]]);
        $this->newComment = '';
        $this->rating = 5;
        $this->loadComments();

        // succès : petit toast FluxUI côté serveur
        Flux::toast(variant: 'success', text: 'Commentaire publié avec succès.');
    }
};
