<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ToggleProjectPin
{
    public const MAX_PINS = 6;

    public function __invoke(Project $project, User $user): bool
    {
        abort_unless($project->is_active, 404);

        return DB::transaction(function () use ($project, $user): bool {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($lockedUser->pinnedProjects()->whereKey($project->getKey())->exists()) {
                $lockedUser->pinnedProjects()->detach($project->getKey());

                return false;
            }

            if ($lockedUser->pinnedProjects()->count() >= self::MAX_PINS) {
                throw ValidationException::withMessages([
                    'projectPin' => 'Vous pouvez épingler jusqu’à '.self::MAX_PINS.' projets sur votre profil.',
                ]);
            }

            $position = ((int) $lockedUser->pinnedProjects()->max('project_pins.position')) + 1;

            $lockedUser->pinnedProjects()->syncWithoutDetaching([
                $project->getKey() => ['position' => $position],
            ]);
            $lockedUser->starredProjects()->syncWithoutDetaching([$project->getKey()]);

            return true;
        });
    }
}
