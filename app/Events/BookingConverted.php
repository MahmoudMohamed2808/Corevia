<?php

namespace App\Events;

use App\Models\Booking;
use App\Models\WorkOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class BookingConverted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Booking $booking,
        public readonly WorkOrder $workOrder,
    ) {}
}
