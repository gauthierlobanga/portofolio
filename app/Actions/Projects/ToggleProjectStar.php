<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ToggleProjectStar
{
    public function __invoke(Project $project, User $user): bool
    {
        abort_unless($project->is_active, 404);

        return DB::transaction(function () use ($project, $user): bool {
            $isStarred = $user->starredProjects()->whereKey($project->getKey())->exists();

            if ($isStarred) {
                $user->starredProjects()->detach($project->getKey());
                $user->pinnedProjects()->detach($project->getKey());

                return false;
            }

            $user->starredProjects()->syncWithoutDetaching([$project->getKey()]);

            return true;
        });
    }
}
