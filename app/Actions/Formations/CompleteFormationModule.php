<?php

namespace App\Actions\Formations;

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\RewardTransaction;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Services\RewardService;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CompleteFormationModule
{
    public function __invoke(UserAssessmentAttempt $attempt): ?UserModuleProgress
    {
        $attempt->loadMissing(['user', 'assessment.module']);

        $assessment = $attempt->assessment;
        $user = $attempt->user;

        if ($attempt->status !== 'graded' || $assessment->formation_module_id === null) {
            return null;
        }

        $module = $assessment->module;

        return $this->sync($user, $module, $attempt->started_at);
    }

    public function sync(User $user, FormationModule $module, ?DateTimeInterface $startedAt = null): ?UserModuleProgress
    {
        $result = DB::transaction(function () use ($user, $module, $startedAt): ?array {
            $module = FormationModule::query()
                ->with('formation')
                ->whereKey($module->getKey())
                ->lockForUpdate()
                ->first();

            if (! $module || ! $module->is_active || ! $module->formation) {
                return null;
            }

            $formation = $module->formation;
            if (! $formation->canAccessModuleContent($module, $user)
                || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
                return null;
            }

            $progress = UserModuleProgress::query()
                ->where('user_id', $user->getKey())
                ->where('formation_module_id', $module->getKey())
                ->lockForUpdate()
                ->first();
            $wasCompleted = $progress?->status === 'completed';

            $assessments = $module->assessments()
                ->where('is_active', true)
                ->where('type', '!=', 'admission')
                ->with('questions')
                ->get();
            $assessmentIds = $assessments->modelKeys();
            $attempts = $assessmentIds === []
                ? collect()
                : UserAssessmentAttempt::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('assessment_id', $assessmentIds)
                    ->where('status', 'graded')
                    ->whereNotNull('score')
                    ->get(['assessment_id', 'score', 'passed']);
            $bestAttempts = $attempts->groupBy('assessment_id')
                ->map(fn (Collection $assessmentAttempts): UserAssessmentAttempt => $assessmentAttempts->sortByDesc('score')->first());
            $passedAssessmentIds = $attempts
                ->where('passed', true)
                ->pluck('assessment_id')
                ->unique();
            $assessmentRequirementsMet = $assessments->every(
                fn ($assessment): bool => $passedAssessmentIds->contains($assessment->getKey()),
            );

            $projects = $module->projects()
                ->where('is_mandatory', true)
                ->get();
            $projectIds = $projects->modelKeys();
            $gradedSubmissions = $projectIds === []
                ? collect()
                : UserProjectSubmission::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('module_project_id', $projectIds)
                    ->where('status', UserProjectSubmission::STATUS_GRADED)
                    ->whereNotNull('grade')
                    ->get(['module_project_id', 'grade']);
            $bestProjectGrades = $gradedSubmissions->groupBy('module_project_id')
                ->map(fn (Collection $submissions): float => (float) $submissions->max('grade'));
            $projectRequirementsMet = $projects->every(
                fn ($project): bool => $bestProjectGrades->has($project->getKey()),
            );

            $possiblePoints = 0.0;
            $earnedPoints = 0.0;

            foreach ($assessments as $assessment) {
                $assessmentPoints = (float) $assessment->questions->sum('points');
                $possiblePoints += $assessmentPoints;

                $bestAttempt = $bestAttempts->get($assessment->getKey());

                if ($bestAttempt && $assessmentPoints > 0) {
                    $earnedPoints += $assessmentPoints * min(100, max(0, (float) $bestAttempt->score)) / 100;
                }
            }

            foreach ($projects as $project) {
                $projectPoints = max(0, (float) $project->points);
                $possiblePoints += $projectPoints;

                if ($projectPoints > 0 && $bestProjectGrades->has($project->getKey())) {
                    $earnedPoints += min($projectPoints, max(0, $bestProjectGrades->get($project->getKey())));
                }
            }

            $hasAnyGrade = $attempts->isNotEmpty() || $gradedSubmissions->isNotEmpty();
            $score = $hasAnyGrade && $possiblePoints > 0
                ? round(($earnedPoints / $possiblePoints) * 100, 2)
                : null;
            $requirementsMet = $assessmentRequirementsMet && $projectRequirementsMet;
            $isCompleted = $wasCompleted || $requirementsMet;
            $firstActivityAt = $startedAt
                ?? UserAssessmentAttempt::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('assessment_id', $assessmentIds)
                    ->whereNotNull('started_at')
                    ->min('started_at');
            $firstActivityAt = $firstActivityAt
                ? Carbon::parse($firstActivityAt)
                : UserProjectSubmission::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('module_project_id', $projectIds)
                    ->whereNotNull('submitted_at')
                    ->min('submitted_at');

            if ($firstActivityAt && ! ($firstActivityAt instanceof Carbon)) {
                $firstActivityAt = Carbon::parse($firstActivityAt);
            }

            $progress ??= new UserModuleProgress([
                'user_id' => $user->getKey(),
                'formation_module_id' => $module->getKey(),
            ]);

            $progress->forceFill([
                'started_at' => $progress->started_at ?? $firstActivityAt ?? now(),
                'score' => $score,
                'status' => $isCompleted ? 'completed' : ($hasAnyGrade ? 'in_progress' : ($progress->status ?: 'pending')),
                'completed_at' => $isCompleted ? ($progress->completed_at ?? now()) : null,
            ])->save();

            return [
                'progress' => $progress,
                'module' => $module,
                'registration' => FormationRegistration::query()
                    ->where('user_id', $user->getKey())
                    ->where('formation_id', $formation->getKey())
                    ->withActiveAccess()
                    ->first(),
                'just_completed' => $isCompleted && ! $wasCompleted,
            ];
        }, attempts: 3);

        if (! $result) {
            return null;
        }

        if ($result['just_completed']) {
            app(TrackPortfolioEvent::class)('module_completed', $result['module'], [
                'module_number' => $result['module']->sort_order,
            ]);

            $rewardUser = User::query()->find($user->getKey());
            if ($rewardUser instanceof User) {
                app(RewardService::class)->awardPoints(
                    user: $rewardUser,
                    points: RewardService::POINTS_MODULE_COMPLETED,
                    actionType: RewardTransaction::ACTION_MODULE_COMPLETED,
                    description: __('Module terminé : :title', ['title' => $result['module']->title]),
                    source: $result['module'],
                    idempotencyKey: 'module_completed:'.$rewardUser->getKey().':'.$result['module']->getKey(),
                    recordDailyStreak: true,
                );
            }
        }

        if ($result['progress']->status === 'completed' && $result['registration']) {
            app(IssueFormationCertificate::class)($result['registration']);
        }

        return $result['progress'];
    }
}
