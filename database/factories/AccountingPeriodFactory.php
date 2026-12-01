<?php

namespace Database\Factories;

use App\Models\FiscalYear;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountingPeriod>
 */
class AccountingPeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $month = fake()->numberBetween(1, 12);
        $year = fake()->numberBetween(2020, 2030);
        $startsOn = CarbonImmutable::create($year, $month, 1);

        return [
            'fiscal_year_id' => FiscalYear::factory(),
            'period_number' => $month,
            'name' => 'الفترة '.$month,
            'starts_on' => $startsOn->toDateString(),
            'ends_on' => $startsOn->endOfMonth()->toDateString(),
            'status' => 'OPEN',
            'closed_at' => null,
            'closed_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the accounting period has been closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CLOSED',
            'closed_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
