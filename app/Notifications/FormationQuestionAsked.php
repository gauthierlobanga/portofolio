<?php

namespace App\Notifications;

use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class FormationQuestionAsked extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationQuestion $question)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'questions', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->question->loadMissing(['user', 'module.formation']);

        return (new MailMessage)
            ->subject('Nouvelle question dans votre formation')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line($this->question->user->name.' a posé une question dans « '.$this->question->module->formation->title.' ».')
            ->line(Str::limit($this->question->title, 200))
            ->action('Répondre à la question', $this->questionUrl());
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->question->loadMissing(['user', 'module.formation']);
        $module = $this->question->module;
        $author = $this->question->user;
        $moduleTitle = $module instanceof FormationModule ? $module->title : 'un module';
        $authorName = $author instanceof User ? $author->name : 'Un apprenant';

        return new WebPushMessage(
            title: 'Nouvelle question d’un apprenant',
            body: $authorName.' a posé une question dans « '.$moduleTitle.' ».',
            tag: 'question-'.$this->question->getKey(),
            url: $this->questionUrl(),
            actions: [
                ['action' => 'open', 'title' => 'Répondre'],
            ],
            type: 'formation_question_asked',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->question->loadMissing(['user', 'module.formation']);

        return [
            'type' => 'formation_question_asked',
            'title' => 'Nouvelle question : « '.$this->question->title.' »',
            'message' => $this->question->user->name.' a posé une question dans le module « '.$this->question->module->title.' ».',
            'question_id' => $this->question->getKey(),
            'formation_id' => $this->question->module->formation->getKey(),
            'formation_title' => $this->question->module->formation->title,
            'url' => $this->questionUrl(),
        ];
    }

    private function questionUrl(): string
    {
        return route('questions.index', ['question' => $this->question->getKey()]);
    }
}
