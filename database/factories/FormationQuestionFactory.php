<?php

namespace Database\Factories;

use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormationQuestion>
 */
class FormationQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formation_module_id' => FormationModule::factory(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(6),
            'body' => fake()->paragraphs(2, true),
            'is_resolved' => false,
        ];
    }
}
