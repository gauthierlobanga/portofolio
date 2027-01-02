<?php

namespace App\Actions\Assessments;

use App\Models\Assessment;
use App\Models\ExamRetakePurchase;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExamRetakeAccess
{
    public function startInitial(Assessment $assessment, User $user): UserAssessmentAttempt
    {
        return DB::transaction(function () use ($assessment, $user): UserAssessmentAttempt {
            $locked = Assessment::query()->whereKey($assessment->getKey())->lockForUpdate()->firstOrFail();
            $locked->loadMissing(['formation', 'module.formation']);
            $formation = $locked->module ? $locked->module->formation : $locked->formation;
            abort_unless($locked->type === 'exam' && $locked->is_active && $locked->isAvailableFor($user)
                && $user->is_active && $user->hasVerifiedEmail() && $formation
                && $formation->is_active && $formation->published_at?->isPast()
                && $formation->canAccessLearningContent($user)
                && (! $locked->module || ($locked->module->is_active && $formation->canAccessModuleContent($locked->module, $user)
                    && $locked->module->prerequisitesSatisfiedFor((string) $user->getKey())))
                && ($formation->delivery_mode !== 'in_person' || $locked->hasActiveParticipant($user))
                && $this->prerequisitesSatisfied($locked, $user), 403);

            $attempts = UserAssessmentAttempt::query()->where('user_id', $user->getKey())
                ->where('assessment_id', $locked->getKey())->whereNull('competition_announcement_id');
            $existing = (clone $attempts)->where('status', 'started')->first();
            if ($existing) {
                return $existing;
            }
            abort_if((clone $attempts)->where('passed', true)->exists()
                || (clone $attempts)->where('status', '!=', 'graded')->exists() || $attempts->count() >= 2, 403);

            return $this->createAttempt($locked, $user);
        }, attempts: 3);
    }

    private function createAttempt(Assessment $assessment, User $user): UserAssessmentAttempt
    {
        $questionIds = $assessment->questions()->orderBy('sort_order')->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)->all();
        abort_if($questionIds === [], 404);
        if ($assessment->randomize_questions) {
            shuffle($questionIds);
        }
        if ($assessment->question_pool_count !== null) {
            $questionIds = array_slice($questionIds, 0, max(1, $assessment->question_pool_count));
        }

        return UserAssessmentAttempt::query()->create([
            'user_id' => $user->getKey(), 'assessment_id' => $assessment->getKey(),
            'status' => 'started', 'started_at' => now(), 'last_activity_at' => now(),
            'question_order' => $questionIds,
        ]);
    }

    public function prerequisitesSatisfied(Assessment $assessment, User $user): bool
    {
        $assessment->loadMissing(['formation', 'module.formation']);
        $formation = $assessment->module ? $assessment->module->formation : $assessment->formation;
        if (! $formation) {
            return false;
        }

        $modules = $formation->modules()->where('is_active', true);
        if ($assessment->module) {
            $modules->where('sort_order', '<', $assessment->module->sort_order);
        }
        $moduleIds = $modules->pluck('id');
        $completed = UserModuleProgress::query()->where('user_id', $user->getKey())
            ->whereIn('formation_module_id', $moduleIds)->where('status', 'completed')
            ->distinct()->count('formation_module_id');
        if ($completed !== $moduleIds->count()) {
            return false;
        }

        $requiredAssessments = Assessment::query()->where('is_active', true)
            ->whereIn('formation_module_id', $moduleIds)->where('type', '!=', 'admission')->pluck('id');
        $passed = UserAssessmentAttempt::query()->where('user_id', $user->getKey())
            ->whereIn('assessment_id', $requiredAssessments)->where('status', 'graded')
            ->where('passed', true)->distinct()->count('assessment_id');
        $projects = ModuleProject::query()->whereIn('formation_module_id', $moduleIds)
            ->where(fn (Builder $query): Builder => $query->where('is_mandatory', true)->orWhere('is_final_evidence', true))
            ->pluck('id');
        $graded = UserProjectSubmission::query()->where('user_id', $user->getKey())
            ->whereIn('module_project_id', $projects)->where('status', UserProjectSubmission::STATUS_GRADED)
            ->distinct()->count('module_project_id');

        return $passed === $requiredAssessments->count() && $graded === $projects->count();
    }

    public function eligible(Assessment $assessment, User $user): bool
    {
        if ($assessment->type !== 'exam' || ! $assessment->is_active || ! $assessment->isAvailableFor($user)) {
            return false;
        }

        $assessment->loadMissing(['formation', 'module.formation']);
        $module = $assessment->module;
        $formation = $module ? $module->formation : $assessment->formation;
        if (! $user->is_active || ! $user->hasVerifiedEmail()
            || ! $formation || ! $formation->is_active || ! $formation->published_at?->isPast()
            || ! $formation->canAccessLearningContent($user)
            || ! $this->prerequisitesSatisfied($assessment, $user)
            || ($module && (! $module->is_active || ! $formation->canAccessModuleContent($module, $user)
                || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())))) {
            return false;
        }

        $attempts = UserAssessmentAttempt::query()
            ->where('assessment_id', $assessment->getKey())
            ->where('user_id', $user->getKey())
            ->whereNull('competition_announcement_id');

        return ! (clone $attempts)->where('status', 'started')->exists()
            && ! (clone $attempts)->where('status', 'completed')->exists()
            && ! (clone $attempts)->where('passed', true)->exists()
            && (clone $attempts)->where('status', 'graded')->where('passed', false)->count() >= 2;
    }

    public function start(Assessment $assessment, User $user): UserAssessmentAttempt
    {
        return DB::transaction(function () use ($assessment, $user): UserAssessmentAttempt {
            $locked = Assessment::query()->lockForUpdate()->whereKey($assessment->getKey())->firstOrFail();
            abort_unless($this->eligible($locked, $user), 403);
            $purchase = ExamRetakePurchase::query()
                ->where('assessment_id', $locked->getKey())
                ->where('user_id', $user->getKey())
                ->where('status', ExamRetakePurchase::PAID)
                ->whereNull('attempt_id')
                ->lockForUpdate()
                ->firstOrFail();

            $attempt = $this->createAttempt($locked, $user);
            $purchase->update(['attempt_id' => $attempt->getKey()]);

            return $attempt;
        }, attempts: 3);
    }
}
