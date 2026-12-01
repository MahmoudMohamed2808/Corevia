<?php

namespace Database\Factories;

use App\Models\PlatformRole;
use App\Models\PlatformUserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformUserRole>
 */
class PlatformUserRoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role_id' => PlatformRole::factory(),
            'assigned_by_user_id' => null,
        ];
    }
}
