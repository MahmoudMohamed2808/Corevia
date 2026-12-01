<?php

namespace App\Events;

use App\Models\StockCount;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class StockCountRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly StockCount $count) {}
}
