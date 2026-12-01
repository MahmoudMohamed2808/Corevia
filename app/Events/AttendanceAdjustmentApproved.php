<?php

namespace App\Events;

use App\Models\AttendanceAdjustment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AttendanceAdjustmentApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly AttendanceAdjustment $adjustment) {}
}
