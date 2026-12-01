<?php

namespace App\Policies;

use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Support\TenantManager;

class SupplierInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('supplier_invoices.view');
    }

    public function view(User $user, SupplierInvoice $model): bool
    {
        return $user->can('supplier_invoices.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('supplier_invoices.create');
    }

    public function update(User $user, SupplierInvoice $model): bool
    {
        return $user->can('supplier_invoices.update') && $this->isInScope($model);
    }

    public function delete(User $user, SupplierInvoice $model): bool
    {
        return $user->can('supplier_invoices.delete') && $this->isInScope($model);
    }

    public function restore(User $user, SupplierInvoice $model): bool
    {
        return $user->can('supplier_invoices.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, SupplierInvoice $model): bool
    {
        return $user->can('supplier_invoices.delete') && $this->isInScope($model);
    }

    private function isInScope(SupplierInvoice $model): bool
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
