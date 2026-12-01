<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerInvoice>
 */
class CustomerInvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(4, 100, 10000);
        $taxTotal = round($subtotal * 0.14, 4);
        $total = round($subtotal + $taxTotal, 4);

        return [
            'document_type' => DocumentType::Invoice,
            'document_number' => 'INV-'.fake()->unique()->numerify('######'),
            'parent_invoice_id' => null,
            'customer_id' => Customer::factory(),
            'customer_site_id' => null,
            'work_order_id' => null,
            'booking_id' => null,
            'customer_agreement_id' => null,
            'branch_id' => Branch::factory(),
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'tax_total' => $taxTotal,
            'total' => $total,
            'base_total' => $total,
            'paid_amount' => 0,
            'balance' => $total,
            'status' => InvoiceStatus::Draft,
            'issue_date' => fake()->date('Y-m-d', 'now'),
            'due_date' => fake()->optional()->date('Y-m-d', '+1 month'),
            'posted_at' => null,
            'voided_at' => null,
            'void_reason' => null,
            'eta_status' => EtaStatus::NotSubmitted,
            'eta_uuid' => null,
            'eta_reference' => null,
            'eta_submitted_at' => null,
            'eta_accepted_at' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the invoice has been issued and posted.
     */
    public function issued(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Issued,
            'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the invoice has been fully settled.
     */
    public function paid(): static
    {
        return $this->state(function (array $attributes): array {
            $total = (float) ($attributes['total'] ?? 100);

            return [
                'status' => InvoiceStatus::Paid,
                'paid_amount' => $total,
                'balance' => 0,
                'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
            ];
        });
    }

    /**
     * Build a credit note against another invoice.
     */
    public function creditNote(): static
    {
        return $this->state(fn (array $attributes): array => [
            'document_type' => DocumentType::CreditNote,
            'document_number' => 'CN-'.fake()->unique()->numerify('######'),
            'parent_invoice_id' => CustomerInvoice::factory(),
        ]);
    }

    /**
     * Link the invoice to the work order it bills.
     */
    public function forWorkOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'work_order_id' => WorkOrder::factory(),
        ]);
    }

    /**
     * Link the invoice to the booking it bills.
     */
    public function forBooking(): static
    {
        return $this->state(fn (array $attributes): array => [
            'booking_id' => Booking::factory(),
        ]);
    }

    /**
     * Indicate that the invoice was submitted to the ETA.
     */
    public function submittedToEta(): static
    {
        return $this->state(fn (array $attributes): array => [
            'eta_status' => EtaStatus::Submitted,
            'eta_uuid' => fake()->uuid(),
            'eta_submitted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }
}
