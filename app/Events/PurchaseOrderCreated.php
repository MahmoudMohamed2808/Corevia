<?php

namespace App\Events;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PurchaseOrderCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly PurchaseOrder $order) {}
}
