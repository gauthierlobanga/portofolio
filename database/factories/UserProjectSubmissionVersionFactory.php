<?php

namespace Database\Factories;

use App\Models\UserProjectSubmission;
use App\Models\UserProjectSubmissionVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProjectSubmissionVersion>
 */
class UserProjectSubmissionVersionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_project_submission_id' => UserProjectSubmission::factory(),
            'attempt_number' => 1,
            'submission_url' => fake()->url(),
            'source_code' => null,
            'notes' => fake()->sentence(),
            'submitted_at' => now(),
        ];
    }
}
