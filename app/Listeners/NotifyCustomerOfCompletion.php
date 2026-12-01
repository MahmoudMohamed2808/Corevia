<?php

namespace App\Listeners;

use App\Events\WorkOrderCompleted;
use App\Services\Communication\NotificationService;
use App\Services\Support\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;

final class NotifyCustomerOfCompletion implements ShouldQueue
{
    public function __construct(
        protected NotificationService $notifications,
        protected TenantManager $tenants,
    ) {}

    public function handle(WorkOrderCompleted $event): void
    {
        $workOrder = $event->workOrder;
        $tenant = $workOrder->tenant;

        if ($tenant === null || $workOrder->customer_id === null) {
            return;
        }

        $this->tenants->runFor($tenant, function () use ($workOrder): void {
            $this->notifications->queue([
                'template' => 'work_order_completed',
                'body' => 'Your service visit has been completed. Thank you.',
                'channel' => 'IN_APP',
                'recipient_type' => 'customer',
                'recipient_id' => $workOrder->customer_id,
                'variables' => [
                    'work_order' => $workOrder->work_order_number,
                ],
            ]);
        });
    }
}
