<?php

namespace Database\Factories;

use App\Models\CustomerApproval;
use App\Models\Signature;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerApproval>
 */
class CustomerApprovalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'approval_type' => 'QUOTE',
            'amount' => fake()->randomFloat(4, 100, 5000),
            'status' => 'PENDING',
            'channel' => 'ONSITE',
            'requested_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'responded_at' => null,
            'approved_by_name' => null,
            'signature_id' => null,
            'notes' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'APPROVED',
            'responded_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'approved_by_name' => fake()->name(),
            'signature_id' => Signature::factory(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'REJECTED',
            'responded_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXPIRED',
        ]);
    }

    public function extraWork(): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_type' => 'EXTRA_WORK',
        ]);
    }
}
