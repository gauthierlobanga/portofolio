<?php

namespace Database\Factories;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'target_audience' => 'all',
            'type' => 'info',
            'event_type' => 'atelier',
            'event_format' => 'online',
            'title' => fake()->sentence(5),
            'message' => fake()->paragraph(),
            'action_text' => 'Réserver ma place',
            'requires_paid_registration' => true,
            'price' => 25,
            'currency' => 'EUR',
            'payment_instructions' => 'Instructions de paiement de test.',
            'is_active' => true,
        ];
    }
}
