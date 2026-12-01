<?php

namespace Database\Factories;

use App\Enums\JournalStatus;
use App\Models\AccountingPeriod;
use App\Models\Currency;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->randomFloat(4, 100, 10000);

        return [
            'entry_number' => 'JE-'.fake()->unique()->numerify('######'),
            'entry_date' => fake()->date('Y-m-d', 'now'),
            'accounting_period_id' => null,
            'source_type' => 'MANUAL',
            'source_public_id' => null,
            'description' => fake()->sentence(),
            'total_debit' => $total,
            'total_credit' => $total,
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'status' => JournalStatus::Draft,
            'reversal_of_entry_id' => null,
            'posted_at' => null,
            'posted_by_membership_id' => null,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the entry has been posted to the ledger.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => JournalStatus::Posted,
            'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Create an entry in a given accounting period.
     */
    public function inPeriod(): static
    {
        return $this->state(fn (array $attributes): array => [
            'accounting_period_id' => AccountingPeriod::factory(),
        ]);
    }

    /**
     * Mark the entry as the reversal of another one.
     */
    public function reversalOf(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => JournalStatus::Posted,
            'reversal_of_entry_id' => JournalEntry::factory(),
            'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }
}
