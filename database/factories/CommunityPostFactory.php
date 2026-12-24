<?php

namespace Database\Factories;

use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunityPost>
 */
class CommunityPostFactory extends Factory
{
    protected $model = CommunityPost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'formation_id' => null,
            'category' => fake()->randomElement([
                CommunityPost::CATEGORY_DISCUSSION,
                CommunityPost::CATEGORY_SHOWCASE,
                CommunityPost::CATEGORY_HELP,
                CommunityPost::CATEGORY_RESOURCE,
            ]),
            'title' => fake()->sentence(6),
            'body' => fake()->paragraphs(2, true),
            'tags' => ['Laravel', 'Livewire'],
            'is_pinned' => false,
            'likes_count' => 0,
            'comments_count' => 0,
        ];
    }
}
