<?php

namespace Database\Factories;

use App\Models\ServiceArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceArea>
 */
class ServiceAreaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'منطقة '.fake()->city(),
            'city' => fake()->city(),
            'area' => fake()->randomElement(['وسط المدينة', 'الحي الصناعي', 'الضاحية']),
            'country_id' => null,
            'polygon' => [
                [30.00, 31.20],
                [30.05, 31.30],
                [30.10, 31.10],
            ],
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the area has no geofence polygon.
     */
    public function withoutPolygon(): static
    {
        return $this->state(fn (array $attributes): array => [
            'polygon' => null,
        ]);
    }

    /**
     * Indicate that the area is no longer served.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
