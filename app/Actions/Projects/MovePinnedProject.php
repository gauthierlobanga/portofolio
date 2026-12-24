<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MovePinnedProject
{
    public function __invoke(User $user, Project $project, string $direction): bool
    {
        abort_unless(in_array($direction, ['up', 'down'], true), 422);

        return DB::transaction(function () use ($user, $project, $direction): bool {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $pinnedProjects = $lockedUser->pinnedProjects()
                ->lockForUpdate()
                ->get();
            $currentIndex = $pinnedProjects->search(fn (Project $pinnedProject): bool => (string) $pinnedProject->getKey() === (string) $project->getKey());

            if ($currentIndex === false) {
                return false;
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;

            if (! $pinnedProjects->has($targetIndex)) {
                return false;
            }

            $pinnedProjects->splice($currentIndex, 1);
            $pinnedProjects->splice($targetIndex, 0, [$project]);

            foreach ($pinnedProjects->values() as $index => $pinnedProject) {
                $lockedUser->pinnedProjects()->updateExistingPivot($pinnedProject->getKey(), [
                    'position' => $index + 1,
                ]);
            }

            return true;
        });
    }
}
