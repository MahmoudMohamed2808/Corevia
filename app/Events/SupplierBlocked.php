<?php

namespace App\Events;

use App\Models\Supplier;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class SupplierBlocked
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Supplier $supplier) {}
}
