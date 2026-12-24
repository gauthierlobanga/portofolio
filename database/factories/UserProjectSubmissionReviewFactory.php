<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Models\UserProjectSubmissionReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProjectSubmissionReview>
 */
class UserProjectSubmissionReviewFactory extends Factory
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
            'reviewer_id' => User::factory(),
            'status' => UserProjectSubmission::STATUS_GRADED,
            'grade' => fake()->numberBetween(0, 100),
            'feedback' => fake()->paragraph(),
            'published_at' => now(),
        ];
    }
}
