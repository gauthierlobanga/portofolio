<?php

namespace App\Actions\Community;

use App\Models\CommentReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModerateReportedContent
{
    public function resolve(CommentReport $report, User $moderator, ?string $note): void
    {
        $this->updateReport($report, $moderator, CommentReport::STATUS_RESOLVED, $note);
    }

    public function dismiss(CommentReport $report, User $moderator, ?string $note): void
    {
        $this->updateReport($report, $moderator, CommentReport::STATUS_DISMISSED, $note);
    }

    public function hideContent(CommentReport $report, User $moderator, ?string $note): void
    {
        DB::transaction(function () use ($report, $moderator, $note): void {
            $lockedReport = $this->lockedReport($report);

            if ($lockedReport->comment) {
                $lockedReport->comment->delete();
            } elseif ($lockedReport->question) {
                $lockedReport->question->update(['is_hidden' => true]);
            } elseif ($lockedReport->reply) {
                $wasBestAnswer = $lockedReport->reply->is_best_answer;
                $lockedReport->reply->update(['is_hidden' => true, 'is_best_answer' => false]);

                if ($wasBestAnswer) {
                    $lockedReport->reply->question()->update(['is_resolved' => false]);
                }
            } elseif ($lockedReport->communityPost) {
                $lockedReport->communityPost->delete();
            }

            $lockedReport->update([
                'status' => CommentReport::STATUS_RESOLVED,
                'moderated_by' => $moderator->getKey(),
                'moderated_at' => now(),
                'resolution_note' => $this->normalizeNote($note),
            ]);
        });
    }

    public function restoreContent(CommentReport $report, User $moderator, ?string $note): void
    {
        DB::transaction(function () use ($report, $moderator, $note): void {
            $lockedReport = $this->lockedReport($report);

            if ($lockedReport->comment?->trashed()) {
                $lockedReport->comment->restore();
            } elseif ($lockedReport->question?->is_hidden) {
                $lockedReport->question->update(['is_hidden' => false]);
            } elseif ($lockedReport->reply?->is_hidden) {
                $lockedReport->reply->update(['is_hidden' => false]);
            } elseif ($lockedReport->communityPost?->trashed()) {
                $lockedReport->communityPost->restore();
            }

            $lockedReport->update([
                'status' => CommentReport::STATUS_RESOLVED,
                'moderated_by' => $moderator->getKey(),
                'moderated_at' => now(),
                'resolution_note' => $this->normalizeNote($note),
            ]);
        });
    }

    private function updateReport(CommentReport $report, User $moderator, string $status, ?string $note): void
    {
        DB::transaction(function () use ($report, $moderator, $status, $note): void {
            $this->lockedReport($report)->update([
                'status' => $status,
                'moderated_by' => $moderator->getKey(),
                'moderated_at' => now(),
                'resolution_note' => $this->normalizeNote($note),
            ]);
        });
    }

    private function lockedReport(CommentReport $report): CommentReport
    {
        return CommentReport::query()
            ->with(['comment', 'question', 'reply', 'communityPost'])
            ->lockForUpdate()
            ->findOrFail($report->getKey());
    }

    private function normalizeNote(?string $note): ?string
    {
        $normalizedNote = trim((string) $note);

        return $normalizedNote === '' ? null : $normalizedNote;
    }
}
