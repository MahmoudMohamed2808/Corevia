<?php

namespace App\Events;

use App\Models\StockMovement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class StockMovementPosted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly StockMovement $movement) {}
}
