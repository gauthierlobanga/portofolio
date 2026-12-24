<?php

namespace Database\Factories;

use App\Models\FormationCertificate;
use App\Models\FormationRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FormationCertificate>
 */
class FormationCertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formation_registration_id' => FormationRegistration::factory(),
            'formation_id' => fn (array $attributes): string => FormationRegistration::query()
                ->findOrFail($attributes['formation_registration_id'])
                ->formation_id,
            'user_id' => fn (array $attributes): string => FormationRegistration::query()
                ->findOrFail($attributes['formation_registration_id'])
                ->user_id,
            'certificate_number' => Str::upper(Str::random(32)),
            'issued_at' => now(),
            'revoked_at' => null,
        ];
    }
}
