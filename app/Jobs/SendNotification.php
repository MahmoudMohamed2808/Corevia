<?php

namespace App\Jobs;

use App\Enums\DeliveryStatus;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Models\Tenant;
use App\Services\Communication\NotificationService;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendNotification implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 120, 300];

    public int $timeout = 60;

    public function __construct(
        public int $tenantId,
        public int $deliveryId,
    ) {}

    public function uniqueId(): string
    {
        return "notification:{$this->deliveryId}";
    }

    public function handle(
        NotificationService $notifications,
        TenantManager $tenants,
        ClockService $clock,
    ): void {
        $tenant = Tenant::find($this->tenantId);

        if ($tenant === null) {
            return;
        }

        $tenants->runFor($tenant, function () use ($notifications, $clock): void {
            $delivery = NotificationDelivery::query()->find($this->deliveryId);

            if ($delivery === null || $delivery->status !== DeliveryStatus::Queued) {
                return;
            }

            if ($delivery->scheduled_at !== null && $delivery->scheduled_at->gt($clock->now())) {
                $this->release(60);

                return;
            }

            $notifications->sendNow([
                'delivery_id' => $delivery->id,
                'template' => $delivery->notification_template_id !== null
                    ? (string) (NotificationTemplate::query()->whereKey($delivery->notification_template_id)->value('code') ?? '')
                    : '',
                'channel' => $delivery->channel,
                'recipient_type' => $delivery->recipient_type,
                'recipient_id' => $delivery->recipient_id,
                'recipient_address' => $delivery->recipient_address,
            ]);
        });
    }
}
