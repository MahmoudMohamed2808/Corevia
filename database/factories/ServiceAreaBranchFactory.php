<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\ServiceArea;
use App\Models\ServiceAreaBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceAreaBranch>
 */
class ServiceAreaBranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_area_id' => ServiceArea::factory(),
            'branch_id' => Branch::factory(),
        ];
    }
}
