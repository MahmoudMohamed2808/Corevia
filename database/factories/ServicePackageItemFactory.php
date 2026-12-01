<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\ServicePackageItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePackageItem>
 */
class ServicePackageItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_package_id' => ServicePackage::factory(),
            'service_id' => Service::factory(),
            'quantity' => 1,
            'sort_order' => 0,
        ];
    }
}
