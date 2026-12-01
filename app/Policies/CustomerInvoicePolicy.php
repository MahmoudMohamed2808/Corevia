<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\CustomerInvoice;
use App\Models\User;
use App\Services\Support\TenantManager;

class CustomerInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customer_invoices.view');
    }

    public function view(User $user, CustomerInvoice $model): bool
    {
        return $user->can('customer_invoices.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('customer_invoices.create');
    }

    /** Issued (and later) invoices are immutable. */
    public function update(User $user, CustomerInvoice $model): bool
    {
        return $this->isDraft($model)
            && $user->can('customer_invoices.update')
            && $this->isInScope($model);
    }

    /** Issued (and later) invoices are immutable. */
    public function delete(User $user, CustomerInvoice $model): bool
    {
        return $this->isDraft($model)
            && $user->can('customer_invoices.delete')
            && $this->isInScope($model);
    }

    public function restore(User $user, CustomerInvoice $model): bool
    {
        return $user->can('customer_invoices.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, CustomerInvoice $model): bool
    {
        return $user->can('customer_invoices.delete') && $this->isInScope($model);
    }

    private function isDraft(CustomerInvoice $model): bool
    {
        $status = $model->getAttributes()['status'] ?? null;

        if ($status instanceof InvoiceStatus) {
            return $status === InvoiceStatus::Draft;
        }

        return $status === null
            || $status === InvoiceStatus::Draft->value
            || $status === 'DRAFT';
    }

    private function isInScope(CustomerInvoice $model): bool
    {
        $tenantManager = app(TenantManager::class);
        $attributes = $model->getAttributes();

        if (array_key_exists('tenant_id', $attributes)
            && $attributes['tenant_id'] !== null
            && (int) $attributes['tenant_id'] !== $tenantManager->tenantId()
        ) {
            return false;
        }

        if (array_key_exists('branch_id', $attributes)
            && $attributes['branch_id'] !== null
            && ! $tenantManager->canAccessBranch((int) $attributes['branch_id'])
        ) {
            return false;
        }

        return true;
    }
}
