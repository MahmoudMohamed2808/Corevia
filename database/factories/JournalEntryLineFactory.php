<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntryLine>
 */
class JournalEntryLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_entry_id' => JournalEntry::factory(),
            'line_number' => 1,
            'account_id' => Account::factory(),
            'debit_amount' => fake()->randomFloat(4, 50, 5000),
            'credit_amount' => 0,
            'description' => fake()->optional()->sentence(),
            'branch_id' => null,
            'cost_center_id' => null,
            'customer_id' => null,
            'supplier_id' => null,
            'work_order_id' => null,
        ];
    }

    /**
     * Build a credit-side line.
     */
    public function credit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'debit_amount' => 0,
            'credit_amount' => 50,
        ]);
    }

    /**
     * Build a debit-side line.
     */
    public function debit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'debit_amount' => 50,
            'credit_amount' => 0,
        ]);
    }

    /**
     * Link the line to a customer.
     */
    public function forCustomer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => Customer::factory(),
        ]);
    }

    /**
     * Link the line to a supplier.
     */
    public function forSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'supplier_id' => Supplier::factory(),
        ]);
    }

    /**
     * Link the line to a work order.
     */
    public function forWorkOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'work_order_id' => WorkOrder::factory(),
        ]);
    }
}
