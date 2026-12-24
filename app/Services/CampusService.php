<?php

namespace App\Services;

use App\Models\CampusAccessLog;
use App\Models\CampusProject;
use App\Models\User;

class CampusService
{
    /** @return list<array{label: string, completed: bool}> */
    public function defaultMilestones(): array
    {
        return [
            ['label' => 'Valider le sujet et la problématique', 'completed' => false],
            ['label' => 'Présenter le plan de travail', 'completed' => false],
            ['label' => 'Réaliser la recherche et les maquettes', 'completed' => false],
            ['label' => 'Développer et tester le projet', 'completed' => false],
            ['label' => 'Rédiger le mémoire', 'completed' => false],
            ['label' => 'Préparer la soutenance', 'completed' => false],
        ];
    }

    /** @param array<string, mixed> $metadata */
    public function logAccess(User $student, ?User $actor, string $action, array $metadata = []): CampusAccessLog
    {
        return CampusAccessLog::query()->create([
            'student_id' => $student->getKey(),
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }

    public function projectFor(User $student): CampusProject
    {
        return CampusProject::query()->firstOrCreate(
            ['user_id' => $student->getKey()],
            ['milestones' => $this->defaultMilestones()],
        );
    }
}
