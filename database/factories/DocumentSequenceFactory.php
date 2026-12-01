<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\DocumentSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentSequence>
 */
class DocumentSequenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type' => 'invoice',
            'fiscal_year' => (int) fake()->date('Y'),
            'branch_id' => null,
            'prefix' => 'INV-',
            'next_number' => 1,
            'padding' => 6,
        ];
    }

    /**
     * Scope the sequence to a single branch.
     */
    public function forBranch(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => Branch::factory(),
        ]);
    }
}
