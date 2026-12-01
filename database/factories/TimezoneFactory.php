<?php

namespace Database\Factories;

use App\Models\Timezone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Timezone>
 */
class TimezoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->timezone();

        return [
            'name' => $name,
            'label' => str_replace(['_', '/'], [' ', ' / '], $name),
            'is_active' => true,
        ];
    }
}
