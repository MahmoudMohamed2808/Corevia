<?php

namespace App\Events;

use App\Models\CustomerPayment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PaymentRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly CustomerPayment $payment) {}
}
