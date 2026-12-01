<?php

namespace Database\Factories;

use App\Enums\EtaStatus;
use App\Models\CustomerInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EtaSubmission>
 */
class EtaSubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_invoice_id' => CustomerInvoice::factory(),
            'document_type' => 'INVOICE',
            'attempt_number' => 1,
            'request_payload' => ['invoice_number' => 'INV-'.fake()->numerify('######')],
            'response_payload' => ['status' => 'SUBMITTED'],
            'http_status' => 200,
            'status' => EtaStatus::Submitted,
            'eta_uuid' => fake()->uuid(),
            'eta_reference' => fake()->numerify('ETA-########'),
            'error_code' => null,
            'error_message' => null,
            'submitted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }

    /**
     * Indicate that the ETA accepted the document.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EtaStatus::Accepted,
            'http_status' => 200,
        ]);
    }

    /**
     * Indicate that the ETA rejected the document.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EtaStatus::Rejected,
            'error_code' => 'INVALID_DOCUMENT',
            'error_message' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the submission failed at the transport level.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EtaStatus::Failed,
            'http_status' => 500,
            'error_message' => fake()->sentence(),
        ]);
    }
}
