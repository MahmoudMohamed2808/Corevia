<?php

namespace App\Events;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PurchaseRequestConverted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PurchaseRequest $request,
        public readonly PurchaseOrder $order,
    ) {}
}
