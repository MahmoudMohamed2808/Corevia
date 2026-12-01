<?php

namespace Database\Factories;

use App\Enums\InspectionResult;
use App\Models\Asset;
use App\Models\AssetInspection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetInspection>
 */
class AssetInspectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'work_order_id' => null,
            'visit_id' => null,
            'inspection_type' => 'PERIODIC',
            'inspected_at' => fake()->dateTimeBetween('-1 year', 'now'),
            'inspected_by_employee_id' => null,
            'result' => InspectionResult::Pass,
            'findings' => fake()->sentence(),
            'next_due_at' => fake()->dateTimeBetween('now', '+1 year')?->format('Y-m-d'),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => InspectionResult::Fail,
        ]);
    }

    public function needsFollowup(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => InspectionResult::NeedsFollowup,
        ]);
    }

    public function postRepair(): static
    {
        return $this->state(fn (array $attributes): array => [
            'inspection_type' => 'POST_REPAIR',
        ]);
    }
}
