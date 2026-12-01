<?php

namespace Database\Factories;

use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use App\Models\PlatformRolePermission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformRolePermission>
 */
class PlatformRolePermissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => PlatformRole::factory(),
            'permission_id' => PlatformPermission::factory(),
        ];
    }
}
