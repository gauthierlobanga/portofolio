<?php

namespace Database\Factories;

use App\Models\Formation;
use App\Models\FormationModule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FormationModule>
 */
class FormationModuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'formation_id' => Formation::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(),
            'sort_order' => fake()->numberBetween(0, 20),
            'is_active' => true,
            'is_paid' => false,
            'price' => null,
            'prerequisite_module_id' => null,
            'objectives' => [],
        ];
    }
}
