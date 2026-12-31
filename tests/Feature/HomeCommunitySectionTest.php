<?php

use App\Models\CampusGroup;
use App\Models\CommunityPost;
use App\Models\User;

it('shows the early-member prompt only for groups without members or discussions', function (): void {
    $emptyGroup = CampusGroup::factory()->create([
        'name' => 'Groupe sans activité',
        'visibility' => CampusGroup::VISIBILITY_PUBLIC,
        'is_active' => true,
        'cover_path' => 'campus/groups/empty/cover.jpg',
        'avatar_path' => 'campus/groups/empty/avatar.png',
    ]);
    $memberGroup = CampusGroup::factory()->create([
        'name' => 'Groupe avec membre',
        'visibility' => CampusGroup::VISIBILITY_PUBLIC,
        'is_active' => true,
    ]);
    $discussionGroup = CampusGroup::factory()->create([
        'name' => 'Groupe avec discussion',
        'visibility' => CampusGroup::VISIBILITY_PUBLIC,
        'is_active' => true,
    ]);

    $member = User::factory()->create();
    $memberGroup->members()->attach($member->getKey(), [
        'status' => 'active',
        'joined_at' => now(),
    ]);
    CommunityPost::factory()->create([
        'campus_group_id' => $discussionGroup->getKey(),
    ]);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee($emptyGroup->name)
        ->assertSee($memberGroup->name)
        ->assertSee($discussionGroup->name)
        ->assertSee(route('dashboard.community.groups.show', ['group' => $emptyGroup->getKey()]))
        ->assertSee(route('campus.groups.assets', ['group' => $emptyGroup->getKey(), 'asset' => 'cover']))
        ->assertSee(route('campus.groups.assets', ['group' => $emptyGroup->getKey(), 'asset' => 'avatar']))
        ->assertSee('aspect-video')
        ->assertSeeHtml('size-full object-contain')
        ->assertSeeHtml('size-full object-cover')
        ->assertSeeHtml('rounded-full border-4 border-white');

    expect(substr_count($response->getContent(), __('Soyez parmi les premiers')))->toBe(1);
});
