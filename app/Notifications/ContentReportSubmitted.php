<?php

namespace App\Notifications;

use App\Models\CommentReport;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ContentReportSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CommentReport $report,
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', PusherBeamsChannel::class];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync', PusherBeamsChannel::class => 'deferred'];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $data = $this->toArray($notifiable);

        return new WebPushMessage(
            title: 'Nouveau signalement à examiner',
            body: 'Un membre a signalé un contenu dans l’espace d’échange.',
            tag: 'signalement-'.$this->report->getKey(),
            url: (string) ($data['url'] ?? route('notifications')),
            actions: [
                ['action' => 'open', 'title' => 'Examiner'],
            ],
            type: 'content_report_submitted',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->report->loadMissing(['user:id,name', 'comment', 'question.module.formation', 'reply.question.module.formation', 'communityPost']);

        $url = match (true) {
            $this->report->formation_question_id !== null => route('questions.index', ['question' => $this->report->formation_question_id]),
            $this->report->reply?->formation_question_id !== null => route('questions.index', ['question' => $this->report->reply->formation_question_id]),
            $this->report->community_post_id !== null => route('community', ['sujet' => $this->report->community_post_id]),
            default => route('notifications'),
        };

        return [
            'type' => 'content_report_submitted',
            'title' => 'Nouveau signalement à examiner',
            'message' => 'Un contenu a été signalé. Consultez le détail dans l’administration.',
            'report_id' => (string) $this->report->getKey(),
            'content_type' => $this->report->reported_content_type,
            'reason' => $this->report->reason,
            'reporter_name' => $this->report->user?->name ?? __('Membre'),
            'excerpt' => mb_strimwidth($this->report->reported_content, 0, 140, '…'),
            'url' => $url,
        ];
    }
}
