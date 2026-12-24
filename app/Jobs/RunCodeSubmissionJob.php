<?php

namespace App\Jobs;

use App\Actions\Formations\CompleteFormationModule;
use App\Models\CodeSubmission;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Services\Judge0Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunCodeSubmissionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public CodeSubmission $submission)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $submission = $this->submission->fresh();
        if (! $submission) {
            return;
        }

        $submission->loadMissing('question');
        $submission->update(['status' => 'running']);

        try {
            $client = new Judge0Client;
            $language = $submission->language ?? 'php';
            $question = $submission->question;
            $options = [];

            if (filled($question?->code_test_input)) {
                $options['stdin'] = $question->code_test_input;
            }

            if (filled($question?->expected_output)) {
                $options['expected_output'] = $question->expected_output;
            }

            $result = $client->submit($submission->source_code, $language, $options);

            if (! $result['ok']) {
                $submission->update([
                    'status' => 'failed',
                    'run_output' => $result['body'] ?? null,
                    'test_results' => $result['body'] ?? null,
                ]);

                $this->recalculateAttempt($submission);

                return;
            }

            $body = $result['body'] ?? [];
            $stdout = $body['stdout'] ?? null;
            $stderr = $body['stderr'] ?? null;
            $compileOutput = $body['compile_output'] ?? null;
            $status = $body['status'] ?? null;
            $passed = null;
            $expectedOutput = filled($question?->expected_output)
                ? $question->expected_output
                : ($body['expected_output'] ?? null);
            $executionAccepted = match (true) {
                is_array($status) && isset($status['id']) => (int) $status['id'] === 3,
                is_array($status) && isset($status['description']) => $status['description'] === 'Accepted',
                is_string($status) => $status === 'Accepted',
                default => true,
            };

            if ($expectedOutput !== null && isset($stdout)) {
                $passed = $executionAccepted
                    && trim((string) $stdout) === trim((string) $expectedOutput);
            }

            $submission->update([
                'status' => 'completed',
                'run_output' => json_encode([
                    'stdout' => $stdout,
                    'stderr' => $stderr,
                    'compile' => $compileOutput,
                    'status' => $status,
                ], JSON_UNESCAPED_UNICODE),
                'test_results' => $body,
                'passed' => $passed,
                'judge0_token' => $body['token'] ?? null,
            ]);

            if ($passed !== null) {
                $question = $submission->question;
                $points = $passed ? ($question?->points ?? 0) : 0;

                UserAssessmentAnswer::query()
                    ->where('user_assessment_attempt_id', $submission->user_assessment_attempt_id)
                    ->where('assessment_question_id', $submission->assessment_question_id)
                    ->update([
                        'is_correct' => $passed,
                        'points_awarded' => $points,
                    ]);
            }

            $this->recalculateAttempt($submission);
        } catch (\Throwable $exception) {
            Log::error('RunCodeSubmissionJob failed: '.$exception->getMessage());

            $submission->update([
                'status' => 'failed',
                'run_output' => $exception->getMessage(),
            ]);

            $this->recalculateAttempt($submission);
        }
    }

    protected function recalculateAttempt(CodeSubmission $submission): void
    {
        $attempt = UserAssessmentAttempt::with(['assessment.questions', 'answers', 'codeSubmissions'])
            ->find($submission->user_assessment_attempt_id);

        if (! $attempt) {
            return;
        }

        $attempt->recalculateScore();

        $attempt->refresh();

        if ($attempt->status === 'graded') {
            app(CompleteFormationModule::class)($attempt);
        }
    }
}
