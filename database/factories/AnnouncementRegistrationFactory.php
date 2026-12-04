<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnnouncementRegistration>
 */
class AnnouncementRegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'announcement_id' => Announcement::factory(),
            'user_id' => User::factory(),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'participant_type' => fake()->randomElement(['student', 'employee', 'freelance', 'job_seeker', 'other']),
            'amount' => 25,
            'currency' => 'EUR',
            'payment_status' => AnnouncementRegistration::PAYMENT_PENDING,
            'payment_reference' => fake()->optional()->bothify('PAY-########'),
            'terms_accepted_at' => now(),
            'reminders_opt_in' => true,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => AnnouncementRegistration::PAYMENT_PAID,
            'paid_at' => now(),
        ]);
    }
}
