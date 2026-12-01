<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\PurchaseRequest;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequest>
 */
class PurchaseRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_number' => 'PR-'.fake()->unique()->numerify('######'),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'requested_by_membership_id' => TenantMembership::factory(),
            'needed_by' => fake()->optional()->date('Y-m-d', '+1 month'),
            'priority' => 'NORMAL',
            'status' => 'DRAFT',
            'approved_by_membership_id' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the request was submitted for approval.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SUBMITTED',
        ]);
    }

    /**
     * Indicate that the request was approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'APPROVED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the request was converted into a purchase order.
     */
    public function converted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CONVERTED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-2 weeks', '-1 week'),
        ]);
    }

    /**
     * Indicate that the request was rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'REJECTED',
            'rejection_reason' => fake()->sentence(),
        ]);
    }
}
