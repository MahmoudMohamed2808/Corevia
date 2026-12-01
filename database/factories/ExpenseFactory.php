<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(4, 20, 5000);

        return [
            'expense_number' => 'EXP-'.fake()->unique()->numerify('######'),
            'expense_category_id' => ExpenseCategory::factory(),
            'branch_id' => Branch::factory(),
            'supplier_id' => null,
            'work_order_id' => null,
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'amount' => $amount,
            'tax_amount' => 0,
            'total' => $amount,
            'paid_at' => null,
            'payment_method' => 'CASH',
            'status' => 'DRAFT',
            'description' => fake()->sentence(),
            'receipt_attachment_id' => null,
            'created_by_membership_id' => null,
            'approved_by_membership_id' => null,
            'approved_at' => null,
        ];
    }

    /**
     * Indicate that the expense has been approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'APPROVED',
            'approved_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the expense has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'PAID',
            'paid_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'payment_method' => 'BANK_TRANSFER',
        ]);
    }

    /**
     * Attribute the expense to a supplier.
     */
    public function forSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'supplier_id' => Supplier::factory(),
        ]);
    }

    /**
     * Attribute the expense to a work order.
     */
    public function forWorkOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'work_order_id' => WorkOrder::factory(),
        ]);
    }

    /**
     * Attach the receipt document.
     */
    public function withReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'receipt_attachment_id' => Attachment::factory(),
        ]);
    }
}
