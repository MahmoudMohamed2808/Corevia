<?php

namespace App\Listeners;

use App\Events\PaymentRecorded;
use App\Services\Accounting\PostingService;
use App\Services\Platform\TenantProvisioningService;
use App\Services\Support\TenantManager;

final class PostPaymentToLedger
{
    public function __construct(
        protected PostingService $posting,
        protected TenantManager $tenants,
        protected TenantProvisioningService $provisioning,
    ) {}

    public function handle(PaymentRecorded $event): void
    {
        $payment = $event->payment;
        $tenant = $payment->tenant;

        if ($tenant === null) {
            return;
        }

        $this->provisioning->ensureChartOfAccounts($tenant);
        $this->tenants->runFor($tenant, fn () => $this->posting->postPayment($payment));
    }
}
