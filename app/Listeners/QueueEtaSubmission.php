<?php

namespace App\Listeners;

use App\Enums\EtaStatus;
use App\Events\InvoiceIssued;
use App\Services\Finance\EtaService;
use App\Services\Support\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;

final class QueueEtaSubmission implements ShouldQueue
{
    public function __construct(
        protected EtaService $eta,
        protected TenantManager $tenants,
    ) {}

    public function handle(InvoiceIssued $event): void
    {
        $invoice = $event->invoice;
        $tenant = $invoice->tenant;

        if ($tenant === null) {
            return;
        }

        if (! in_array($invoice->eta_status, [EtaStatus::NotSubmitted, EtaStatus::Failed, EtaStatus::Rejected], true)) {
            return;
        }

        $this->tenants->runFor($tenant, fn () => $this->eta->submit($invoice));
    }
}
