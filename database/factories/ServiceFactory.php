<?php

namespace Database\Factories;

use App\Enums\ServiceType;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_category_id' => ServiceCategory::factory(),
            'code' => 'SRV-'.fake()->unique()->numerify('#####'),
            'name' => fake()->randomElement([
                'صيانة مكيفات',
                'إصلاح سباكة',
                'فحص كهرباء',
                'تركيب أثاث',
            ]),
            'description' => fake()->optional()->sentence(),
            'service_type' => ServiceType::Maintenance,
            'base_price' => fake()->numberBetween(100, 5000),
            'tax_rate_id' => null,
            'duration_minutes' => fake()->randomElement([30, 60, 90, 120]),
            'required_skill_id' => null,
            'required_specialty_id' => null,
            'default_checklist_template_id' => null,
            'requires_asset' => false,
            'requires_approval' => false,
            'is_bookable' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the service is a repair job.
     */
    public function repair(): static
    {
        return $this->state(fn (array $attributes): array => [
            'service_type' => ServiceType::Repair,
        ]);
    }

    /**
     * Indicate that the service is an installation job.
     */
    public function installation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'service_type' => ServiceType::Installation,
        ]);
    }

    /**
     * Indicate that the service is an inspection job.
     */
    public function inspection(): static
    {
        return $this->state(fn (array $attributes): array => [
            'service_type' => ServiceType::Inspection,
        ]);
    }

    /**
     * Indicate that the service cannot be booked directly by customers.
     */
    public function notBookable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_bookable' => false,
        ]);
    }

    /**
     * Indicate that the service requires an approval step.
     */
    public function requiresApproval(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_approval' => true,
        ]);
    }

    /**
     * Indicate that the service is no longer offered.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
