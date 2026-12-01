<?php

namespace Database\Factories;

use App\Models\DocumentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'media_id' => null,
            'attachable_type' => 'customer',
            'attachable_public_id' => (string) Str::ulid(),
            'document_category_id' => DocumentCategory::factory(),
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 5242880),
            'visibility' => 'PRIVATE',
            'uploaded_by_user_id' => null,
            'uploaded_by_membership_id' => null,
            'expires_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Attach the file to an invoice.
     */
    public function forInvoice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'attachable_type' => 'invoice',
        ]);
    }

    /**
     * Attach the file to a work order.
     */
    public function forWorkOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'attachable_type' => 'work_order',
        ]);
    }

    /**
     * Make the file visible outside the tenant.
     */
    public function publicFile(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => 'PUBLIC',
        ]);
    }

    /**
     * Indicate that the file expires on a given date.
     */
    public function expiringOn(string $date): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => $date,
        ]);
    }
}
