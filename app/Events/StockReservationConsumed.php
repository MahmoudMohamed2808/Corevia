<?php

namespace App\Events;

use App\Models\StockMovement;
use App\Models\StockReservation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class StockReservationConsumed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly StockReservation $reservation,
        public readonly StockMovement $movement,
    ) {}
}
