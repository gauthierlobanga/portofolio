<?php

namespace Database\Factories;

use App\Models\FormationQuestion;
use App\Models\FormationQuestionReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormationQuestionReply>
 */
class FormationQuestionReplyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formation_question_id' => FormationQuestion::factory(),
            'user_id' => User::factory(),
            'body' => fake()->paragraphs(2, true),
            'is_best_answer' => false,
        ];
    }
}
