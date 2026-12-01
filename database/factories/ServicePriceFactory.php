<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\ServicePrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePrice>
 */
class ServicePriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'branch_id' => null,
            'service_area_id' => null,
            'customer_id' => null,
            'price' => fake()->numberBetween(100, 5000),
            'min_price' => null,
            'effective_from' => fake()->dateTimeBetween('-6 months', 'now')?->format('Y-m-d'),
            'effective_until' => null,
            'is_active' => true,
        ];
    }

    /**
     * Scope the price to a single branch.
     */
    public function forBranch(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => Branch::factory(),
        ]);
    }

    /**
     * Scope the price to a service area.
     */
    public function forArea(): static
    {
        return $this->state(fn (array $attributes): array => [
            'service_area_id' => ServiceArea::factory(),
        ]);
    }

    /**
     * Scope the price to a single customer.
     */
    public function forCustomer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => Customer::factory(),
        ]);
    }

    /**
     * Indicate that the price is no longer active.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
