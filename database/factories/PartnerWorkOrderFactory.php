<?php

namespace Database\Factories;

use App\Models\Founder;
use App\Models\PartnerFirm;
use App\Models\PartnerWorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerWorkOrder>
 */
class PartnerWorkOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'partner_firm_id' => PartnerFirm::factory(),
            'founder_id' => fn () => Founder::query()->create([
                'email' => fake()->unique()->safeEmail(),
                'company_name' => fake()->company(),
                'full_name' => fake()->name(),
            ])->getKey(),
            'stage' => 1,
            'scope' => 'Review incorporation, share register, IP assignments, licences and data protection.',
            'jurisdictions' => ['Nigeria'],
            'fee_amount' => 600,
            'currency' => 'USD',
            'target_turnaround_days' => 10,
            'status' => PartnerWorkOrder::STATUS_ISSUED,
            'issued_at' => now(),
        ];
    }

    public function held(): static
    {
        return $this->state(['status' => PartnerWorkOrder::STATUS_HELD]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status' => PartnerWorkOrder::STATUS_ACCEPTED,
            'accepted_at' => now(),
            'responded_at' => now(),
            'conflict_confirmed_at' => now(),
        ]);
    }
}
