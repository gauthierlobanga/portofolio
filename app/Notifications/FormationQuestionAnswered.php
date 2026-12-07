<?php

namespace App\Notifications;

use App\Models\FormationQuestionReply;
use App\Models\User;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class FormationQuestionAnswered extends Notification
{
    use RespectsNotificationPreferences;

    public function __construct(public FormationQuestionReply $reply) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $role = $notifiable instanceof User && $notifiable->canAccessTrainerDashboard() ? 'trainer' : 'learner';

        return $this->preferredChannels($notifiable, $role, 'questions', ['database', 'mail', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->reply->loadMissing(['user', 'question.module.formation']);
        $question = $this->reply->question;

        return (new MailMessage)
            ->subject('Votre question a reçu une réponse')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($this->reply->user->name.' a répondu à « '.$question->title.' ».')
            ->line(Str::limit(RichContentRenderer::make($this->reply->body)->toText(), 500))
            ->action('Voir la réponse', $this->questionUrl());
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->reply->loadMissing(['user', 'question.module.formation']);
        $question = $this->reply->question;
        $responder = $this->reply->user;

        return [
            'type' => 'formation_question_answered',
            'title' => $responder->canAccessTrainerDashboard()
                ? 'L’équipe pédagogique a répondu à votre question'
                : 'Un apprenant a répondu à votre question',
            'message' => '« '.$question->title.' » : '.$responder->name.' a publié une réponse.',
            'question_id' => $question->getKey(),
            'formation_id' => $question->module->formation->getKey(),
            'formation_title' => $question->module->formation->title,
            'url' => $this->questionUrl(),
        ];
    }

    private function questionUrl(): string
    {
        return route('questions.index', ['question' => $this->reply->formation_question_id]);
    }
}
