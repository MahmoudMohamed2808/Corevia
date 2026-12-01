<?php

namespace Database\Factories;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantUsageMetric>
 */
class TenantUsageMetricFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = CarbonImmutable::now()->startOfMonth();

        return [
            'metric_code' => fake()->randomElement(['invoices_count', 'users_count', 'storage_bytes', 'api_calls']),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodStart->endOfMonth()->toDateString(),
            'value' => fake()->randomFloat(4, 0, 1000),
        ];
    }
}
