<?php

namespace Database\Factories;

use App\Models\CampusGroup;
use App\Models\CampusGroupTopic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampusGroupTopic>
 */
class CampusGroupTopicFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campus_group_id' => CampusGroup::factory(),
            'name' => fake()->unique()->words(2, true),
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
