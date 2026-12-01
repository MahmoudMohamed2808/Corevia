<?php

namespace Database\Factories;

use App\Models\PlatformPermission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformPermission>
 */
class PlatformPermissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->slug(2);

        return [
            'code' => 'platform.'.$code,
            'module' => fake()->randomElement(['tenants', 'billing', 'support', 'settings']),
            'name' => 'صلاحية '.$code,
            'description' => fake()->sentence(),
        ];
    }
}
