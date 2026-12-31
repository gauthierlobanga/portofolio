<?php

use App\Models\CampusGroup;
use App\Models\CampusGroupTopic;
use App\Models\User;
use Database\Seeders\CampusGroupSeeder;

it('seeds the public Campus group catalogue and preserves DevOps members', function (): void {
    $member = User::factory()->create();
    $devOps = CampusGroup::factory()->create([
        'name' => 'Communauté DevOps',
        'description' => 'Ancienne description',
        'visibility' => CampusGroup::VISIBILITY_PRIVATE,
        'join_policy' => CampusGroup::JOIN_POLICY_APPROVAL,
    ]);
    $devOpsId = $devOps->getKey();
    $devOps->members()->attach($member->getKey(), [
        'status' => 'active',
        'joined_at' => now(),
    ]);

    $this->seed(CampusGroupSeeder::class);

    $renamed = CampusGroup::query()->findOrFail($devOpsId);

    expect($renamed->name)->toBe('Cybersécurité, DevOps & Qualité')
        ->and($renamed->description)->toBe('Sécuriser, tester et déployer ses applications.')
        ->and($renamed->visibility)->toBe(CampusGroup::VISIBILITY_PUBLIC)
        ->and($renamed->join_policy)->toBe(CampusGroup::JOIN_POLICY_OPEN)
        ->and($renamed->activeMembers()->whereKey($member->getKey())->exists())->toBeTrue()
        ->and(CampusGroup::query()->count())->toBe(12)
        ->and(CampusGroup::query()->where('is_active', true)->count())->toBe(9)
        ->and(CampusGroup::query()->where('name', 'Débutants & Orientation')->where('is_active', true)->exists())->toBeTrue()
        ->and(CampusGroup::query()->where('name', 'Entraide Code & Débogage')->where('is_active', true)->exists())->toBeTrue()
        ->and(CampusGroup::query()->where('name', 'Projets & Portfolio')->where('is_active', true)->exists())->toBeTrue()
        ->and(CampusGroup::query()->where('name', 'Carrière, Stages & Freelance')->where('is_active', false)->exists())->toBeTrue();

    expect($renamed->topics()->pluck('name')->all())->toBe(['Sécurité', 'Linux', 'Pest', 'CI/CD'])
        ->and(CampusGroupTopic::query()->count())->toBe(4);

    $this->seed(CampusGroupSeeder::class);

    expect(CampusGroup::query()->count())->toBe(12)
        ->and(CampusGroupTopic::query()->count())->toBe(4);
});
