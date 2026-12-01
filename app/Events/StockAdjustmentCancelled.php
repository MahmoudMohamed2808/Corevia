<?php

namespace App\Events;

use App\Models\StockAdjustment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class StockAdjustmentCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly StockAdjustment $adjustment) {}
}
