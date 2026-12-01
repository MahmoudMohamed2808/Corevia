<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentCategory>
 */
class DocumentCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'DOC-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['عقد', 'فاتورة', 'شهادة', 'صورة', 'مستند آخر']),
            'applies_to' => 'customer',
            'is_required' => false,
            'expires_after_days' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the document must be provided.
     */
    public function required(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_required' => true,
        ]);
    }

    /**
     * Indicate that documents expire after a number of days.
     */
    public function expiringAfter(int $days): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_after_days' => $days,
        ]);
    }

    /**
     * Apply the category to invoices.
     */
    public function forInvoice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'applies_to' => 'invoice',
        ]);
    }
}
