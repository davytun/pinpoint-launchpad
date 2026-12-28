<?php

namespace Database\Factories;

use App\Models\PartnerFirm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerFirm>
 */
class PartnerFirmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' LLP',
            'contact_email' => fake()->unique()->companyEmail(),
            'status' => PartnerFirm::STATUS_ACTIVE,
            'is_related_party' => false,
            'related_party_note' => null,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => PartnerFirm::STATUS_SUSPENDED]);
    }

    public function relatedParty(string $note = 'Related to Pinpoint through common ownership.'): static
    {
        return $this->state(fn (): array => ['is_related_party' => true, 'related_party_note' => $note]);
    }
}
