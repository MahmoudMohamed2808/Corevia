<?php

namespace App\Listeners;

use App\Events\InvoiceIssued;
use App\Services\Accounting\PostingService;
use App\Services\Platform\TenantProvisioningService;
use App\Services\Support\TenantManager;

/**
 * Ledger postings are synchronous: an issued invoice without its journal
 * entry would leave the books inconsistent.
 */
final class PostInvoiceToLedger
{
    public function __construct(
        protected PostingService $posting,
        protected TenantManager $tenants,
        protected TenantProvisioningService $provisioning,
    ) {}

    public function handle(InvoiceIssued $event): void
    {
        $invoice = $event->invoice;
        $tenant = $invoice->tenant;

        if ($tenant === null) {
            return;
        }

        if ($invoice->posted_at !== null) {
            return;
        }

        $this->provisioning->ensureChartOfAccounts($tenant);
        $this->tenants->runFor($tenant, fn () => $this->posting->postInvoice($invoice));
    }
}
