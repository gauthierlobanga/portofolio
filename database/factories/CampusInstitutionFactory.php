<?php

namespace Database\Factories;

use App\Models\CampusInstitution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampusInstitution>
 */
class CampusInstitutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'label' => fake()->company(),
            'description' => fake()->sentence(),
            'logo_key' => null,
            'logo_path' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }
}
