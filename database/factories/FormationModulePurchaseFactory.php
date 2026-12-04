<?php

namespace Database\Factories;

use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormationModulePurchase>
 */
class FormationModulePurchaseFactory extends Factory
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
            'status' => FormationModulePurchase::STATUS_PENDING,
            'amount' => fake()->randomFloat(2, 5, 250),
            'currency' => 'EUR',
            'payment_reference' => strtoupper(fake()->bothify('PAY-########')),
            'terms_accepted_at' => now(),
            'approved_at' => null,
            'admin_notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => FormationModulePurchase::STATUS_PAID,
            'approved_at' => now(),
        ]);
    }
}
