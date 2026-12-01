<?php

namespace App\Events;

use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class WorkOrderAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkOrder $workOrder,
        public readonly WorkOrderAssignment $assignment,
    ) {}
}
