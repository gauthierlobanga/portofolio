<?php

namespace Database\Seeders;

use App\Models\CampusGroup;
use App\Models\CampusGroupTopic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class CampusGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            [
                'name' => 'Développement Web',
                'description' => 'Construire des interfaces accessibles et solides, des bases à la pratique.',
                'is_active' => true,
            ],
            [
                'name' => 'Laravel & TALL Stack',
                'description' => 'Concevoir des applications métier complètes et partager ses projets.',
                'is_active' => true,
            ],
            [
                'name' => 'Données & Web sémantique',
                'description' => 'Modéliser, interroger et analyser les données.',
                'is_active' => true,
            ],
            [
                'name' => 'Cybersécurité, DevOps & Qualité',
                'description' => 'Sécuriser, tester et déployer ses applications.',
                'is_active' => true,
            ],
            [
                'name' => 'IA & Conception logicielle',
                'description' => 'Penser avant de coder, et utiliser l’IA avec méthode.',
                'is_active' => true,
            ],
            [
                'name' => 'Bureautique professionnelle',
                'description' => 'Gagner en efficacité au travail avec des documents et des tableaux soignés.',
                'is_active' => true,
            ],
            [
                'name' => 'Débutants & Orientation',
                'description' => 'Bien démarrer, choisir son parcours et poser ses premières questions.',
                'is_active' => true,
            ],
            [
                'name' => 'Entraide Code & Débogage',
                'description' => 'Partager une erreur et trouver la solution ensemble.',
                'is_active' => true,
            ],
            [
                'name' => 'Projets & Portfolio',
                'description' => 'Présenter ses réalisations et recevoir des retours utiles.',
                'is_active' => true,
            ],
            [
                'name' => 'Carrière, Stages & Freelance',
                'description' => 'Préparer son CV, ses entretiens et trouver des opportunités.',
                'is_active' => false,
            ],
            [
                'name' => 'Certifications & Concours',
                'description' => 'S’entraîner, réviser ensemble et relever des défis.',
                'is_active' => false,
            ],
            [
                'name' => 'Veille Tech & Nouveautés',
                'description' => 'Suivre les nouvelles versions, les outils et les nouveautés de la plateforme.',
                'is_active' => false,
            ],
        ];

        $devOpsName = 'Communauté DevOps';
        $devOpsGroup = CampusGroup::query()
            ->whereIn('name', [$devOpsName, 'Cybersécurité, DevOps & Qualité'])
            ->first();

        if ($devOpsGroup && $devOpsGroup->name === $devOpsName) {
            $devOpsGroup->update([
                'name' => 'Cybersécurité, DevOps & Qualité',
                'description' => 'Sécuriser, tester et déployer ses applications.',
                'is_active' => true,
                'visibility' => CampusGroup::VISIBILITY_PUBLIC,
                'join_policy' => CampusGroup::JOIN_POLICY_OPEN,
            ]);
        }

        foreach ($groups as $group) {
            CampusGroup::query()->updateOrCreate(
                ['name' => $group['name']],
                [
                    'description' => $group['description'],
                    'is_active' => $group['is_active'],
                    'visibility' => CampusGroup::VISIBILITY_PUBLIC,
                    'join_policy' => CampusGroup::JOIN_POLICY_OPEN,
                ],
            );
        }

        $cybersecurityGroup = CampusGroup::query()
            ->where('name', 'Cybersécurité, DevOps & Qualité')
            ->first();

        if ($cybersecurityGroup) {
            foreach (['Sécurité', 'Linux', 'Pest', 'CI/CD'] as $index => $topicName) {
                CampusGroupTopic::query()->updateOrCreate(
                    [
                        'campus_group_id' => $cybersecurityGroup->getKey(),
                        'name' => $topicName,
                    ],
                    ['sort_order' => $index + 1],
                );
            }
        }

        Cache::forget('home_public_campus_groups');
    }
}
