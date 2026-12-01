<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerNote>
 */
class CustomerNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'body' => fake()->paragraph(),
            'is_pinned' => false,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the note should be pinned to the top of the timeline.
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_pinned' => true,
        ]);
    }
}
