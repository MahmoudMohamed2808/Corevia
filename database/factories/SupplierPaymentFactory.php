<?php

namespace Database\Factories;

use App\Models\Currency;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierPayment>
 */
class SupplierPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_number' => 'SPAY-'.fake()->unique()->numerify('######'),
            'supplier_id' => Supplier::factory(),
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'amount' => fake()->randomFloat(4, 100, 10000),
            'unallocated_amount' => 0,
            'method' => 'CASH',
            'reference' => fake()->optional()->numerify('REF-######'),
            'paid_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'status' => 'POSTED',
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the payment is still a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'DRAFT',
        ]);
    }

    /**
     * Indicate that the payment was voided.
     */
    public function void(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'VOID',
        ]);
    }

    /**
     * Pay by bank transfer.
     */
    public function bank(): static
    {
        return $this->state(fn (array $attributes): array => [
            'method' => 'BANK',
        ]);
    }
}
