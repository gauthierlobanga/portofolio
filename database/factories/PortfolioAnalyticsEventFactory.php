<?php

namespace Database\Factories;

use App\Models\PortfolioAnalyticsEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioAnalyticsEvent>
 */
class PortfolioAnalyticsEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_id' => hash('sha256', fake()->uuid()),
            'event' => fake()->randomElement([
                'page_view',
                'search',
                'formation_registration',
                'module_completed',
                'assistant_question',
                'contact_submitted',
            ]),
            'subject_type' => null,
            'subject_id' => null,
            'metadata' => [],
            'created_at' => now(),
        ];
    }
}
