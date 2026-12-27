<?php

namespace App\Jobs;

use App\Actions\Questions\GenerateQuestionAssistantAnswer;
use App\Models\FormationQuestion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateQuestionAssistantAnswerJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public FormationQuestion $question,
        public bool $forceRefresh = false,
    ) {
        $this->afterCommit();
    }

    public function handle(GenerateQuestionAssistantAnswer $generator): void
    {
        if (! $this->question->exists) {
            return;
        }

        $generator->execute($this->question, $this->forceRefresh);
    }
}
