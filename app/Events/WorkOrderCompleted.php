<?php

namespace App\Events;

use App\Models\WorkOrder;
use App\Models\WorkOrderCompletion;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class WorkOrderCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkOrder $workOrder,
        public readonly WorkOrderCompletion $completion,
    ) {}
}
