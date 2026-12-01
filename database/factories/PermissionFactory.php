<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $module = fake()->randomElement(['workorders', 'bookings', 'customers', 'inventory', 'finance', 'staff']);

        return [
            'code' => $module.'.'.fake()->unique()->slug(2),
            'module' => $module,
            'name' => 'صلاحية '.fake()->word(),
            'description' => fake()->sentence(),
        ];
    }
}
