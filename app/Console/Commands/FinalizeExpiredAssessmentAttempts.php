<?php

namespace App\Console\Commands;

use App\Actions\Assessments\FinalizeAssessmentAttempt;
use App\Models\UserAssessmentAttempt;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

#[Signature('app:finalize-expired-assessment-attempts')]
#[Description('Finalise les évaluations échues ou interrompues')]
final class FinalizeExpiredAssessmentAttempts extends Command
{
    public function handle(FinalizeAssessmentAttempt $finalizer): int
    {
        $now = now();
        $inactiveBefore = $now->copy()->subMinutes(2);

        UserAssessmentAttempt::query()
            ->where('status', 'started')
            ->where(function (Builder $attempts) use ($now, $inactiveBefore): void {
                $attempts
                    ->whereRaw('COALESCE(user_assessment_attempts.last_activity_at, user_assessment_attempts.started_at) <= ?', [$inactiveBefore])
                    ->orWhereHas('assessment', fn (Builder $assessment): Builder => $assessment
                        ->where(function (Builder $deadlines) use ($now): void {
                            $deadlines
                                ->where(fn (Builder $closing): Builder => $closing
                                    ->whereNotNull('closes_at')
                                    ->where('closes_at', '<=', $now))
                                ->orWhere(fn (Builder $duration): Builder => $duration
                                    ->whereNotNull('duration_minutes')
                                    ->whereRaw('DATE_ADD(user_assessment_attempts.started_at, INTERVAL assessments.duration_minutes MINUTE) <= ?', [$now]));
                        }));
                $attempts->orWhereExists(fn (QueryBuilder $competition): QueryBuilder => $competition
                    ->selectRaw('1')
                    ->from('announcements')
                    ->join('assessments', 'assessments.id', '=', 'user_assessment_attempts.assessment_id')
                    ->whereColumn('announcements.id', 'user_assessment_attempts.competition_announcement_id')
                    ->whereRaw('DATE_ADD(user_assessment_attempts.started_at, INTERVAL COALESCE(announcements.competition_duration_minutes, assessments.duration_minutes, 30) MINUTE) <= ?', [$now]));
            })
            ->lazyById(100)
            ->each(fn (UserAssessmentAttempt $attempt): mixed => $finalizer->handle($attempt, onlyIfExpired: true));

        return self::SUCCESS;
    }
}
