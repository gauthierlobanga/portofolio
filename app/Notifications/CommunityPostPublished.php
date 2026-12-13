<?php

namespace App\Notifications;

use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class CommunityPostPublished extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public CommunityPost $post, public User $author) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $title = Str::limit($this->post->title, 90);

        return [
            'type' => 'community_post_published',
            'post_id' => (string) $this->post->getKey(),
            'author_id' => (string) $this->author->getKey(),
            'author_name' => $this->author->name,
            'title' => __('Nouvelle publication dans la communauté'),
            'message' => __(':name a publié « :title » dans la communauté.', [
                'name' => $this->author->name,
                'title' => $title,
            ]),
            'url' => route('community', ['sujet' => $this->post->getKey()]),
        ];
    }
}
