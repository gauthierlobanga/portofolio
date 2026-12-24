<?php

namespace App\Notifications;

use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CommunityMemberMentioned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CommunityPost $post,
        public User $mentionedBy,
        public string $context = 'post',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $title = Str::limit($this->post->title, 90);
        $message = match ($this->context) {
            'reply' => __(':name vous a mentionné dans une réponse sur « :title ».', ['name' => $this->mentionedBy->name, 'title' => $title]),
            'all' => __(':name a mentionné toute la communauté dans « :title ».', ['name' => $this->mentionedBy->name, 'title' => $title]),
            default => __(':name vous a tagué dans la publication « :title ».', ['name' => $this->mentionedBy->name, 'title' => $title]),
        };

        return [
            'type' => 'community_member_mentioned',
            'post_id' => (string) $this->post->getKey(),
            'mentioned_by_id' => (string) $this->mentionedBy->getKey(),
            'mentioned_by_name' => $this->mentionedBy->name,
            'context' => $this->context,
            'title' => __('Vous avez été mentionné'),
            'message' => $message,
            'url' => $this->post->campus_group_id
                ? route('dashboard.community.groups.show', [
                    'group' => $this->post->campus_group_id,
                    'onglet' => 'posts',
                ])
                : route('community', ['sujet' => $this->post->getKey()]),
        ];
    }
}
