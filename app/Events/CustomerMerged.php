<?php

namespace App\Events;

use App\Models\Customer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CustomerMerged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Customer $primary,
        public readonly Customer $duplicate,
    ) {}
}
