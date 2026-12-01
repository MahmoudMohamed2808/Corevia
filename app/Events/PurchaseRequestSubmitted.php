<?php

namespace App\Events;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PurchaseRequestSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly PurchaseRequest $request) {}
}
