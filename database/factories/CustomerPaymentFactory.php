<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerPayment>
 */
class CustomerPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(4, 100, 10000);

        return [
            'payment_number' => 'RCP-'.fake()->unique()->numerify('######'),
            'customer_id' => Customer::factory(),
            'branch_id' => Branch::factory(),
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'amount' => $amount,
            'base_amount' => $amount,
            'unallocated_amount' => $amount,
            'method' => 'CASH',
            'reference' => fake()->optional()->numerify('REF-######'),
            'received_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'status' => PaymentStatus::Posted,
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the receipt is still a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Draft,
        ]);
    }

    /**
     * Indicate that the payment was made by bank transfer.
     */
    public function bankTransfer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'method' => 'BANK_TRANSFER',
            'reference' => fake()->numerify('TRX-########'),
        ]);
    }

    /**
     * Indicate that the whole amount has been allocated to invoices.
     */
    public function fullyAllocated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'unallocated_amount' => 0,
        ]);
    }
}
