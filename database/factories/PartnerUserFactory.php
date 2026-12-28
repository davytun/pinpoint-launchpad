<?php

namespace Database\Factories;

use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerUser>
 */
class PartnerUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'partner_firm_id' => PartnerFirm::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => PartnerUser::ROLE_LAWYER,
            'is_supervising_lawyer' => false,
            'must_change_password' => false,
        ];
    }

    public function firmAdmin(): static
    {
        return $this->state(fn (): array => ['role' => PartnerUser::ROLE_FIRM_ADMIN]);
    }

    public function supervising(): static
    {
        return $this->state(fn (): array => ['is_supervising_lawyer' => true]);
    }

    public function removed(): static
    {
        return $this->state(fn (): array => ['removed_at' => now()]);
    }
}
