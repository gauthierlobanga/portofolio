<?php

namespace App\Services;

use App\Models\LearningRelease;
use App\Models\LearningReleaseUserState;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningReleaseService
{
    /** @return Collection<int, LearningRelease> */
    public function visibleTo(User $user): Collection
    {
        $audiences = $this->audiencesFor($user);

        if ($audiences === []) {
            return new Collection;
        }

        return LearningRelease::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->where(function (Builder $query) use ($audiences): void {
                $query->whereJsonContains('audiences', 'all');

                foreach ($audiences as $audience) {
                    $query->orWhereJsonContains('audiences', $audience);
                }
            })
            ->with([
                'steps',
                'userStates' => fn (HasMany $query): HasMany => $query->where('user_id', $user->getKey()),
            ])
            ->latest('published_at')
            ->get()
            ->filter(fn (LearningRelease $release): bool => $this->isIncludedInRollout($release, $user))
            ->values();
    }

    public function findVisibleTo(User $user, string $releaseId): ?LearningRelease
    {
        return $this->visibleTo($user)->firstWhere('id', $releaseId);
    }

    public function nextToastFor(User $user): ?LearningRelease
    {
        $releases = $this->visibleTo($user);

        foreach ($releases as $release) {
            $state = $release->userStates->first();

            if ($state?->status === LearningReleaseUserState::STATUS_STARTED
                && $state->snoozes < 2) {
                return $release;
            }
        }

        foreach ($releases as $release) {
            $state = $release->userStates->first();

            if (($state === null || $state->status === LearningReleaseUserState::STATUS_NEW)
                && ($state->snoozes ?? 0) < 2) {
                return $release;
            }
        }

        return null;
    }

    /** @return array<int, string> */
    private function audiencesFor(User $user): array
    {
        $audiences = [];

        if ($user->canAccessTrainerDashboard()) {
            $audiences[] = 'trainer';
        }

        if ($user->canAccessLearningWorkspace()) {
            $audiences[] = 'learner';
        }

        return $audiences;
    }

    private function isIncludedInRollout(LearningRelease $release, User $user): bool
    {
        $rolloutPercent = max(0, min(100, $release->rollout_percent));

        if ($rolloutPercent === 100) {
            return true;
        }

        if ($rolloutPercent === 0) {
            return false;
        }

        $bucket = hexdec(substr(hash('sha256', $user->getKey().':'.$release->getKey()), 0, 8)) % 100;

        return $bucket < $rolloutPercent;
    }
}
