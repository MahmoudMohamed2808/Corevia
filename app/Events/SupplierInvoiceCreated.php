<?php

namespace App\Events;

use App\Models\SupplierInvoice;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class SupplierInvoiceCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly SupplierInvoice $invoice) {}
}
