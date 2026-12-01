<?php

namespace Database\Factories;

use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_payment_id' => CustomerPayment::factory(),
            'customer_invoice_id' => CustomerInvoice::factory(),
            'amount' => fake()->randomFloat(4, 50, 5000),
        ];
    }
}
