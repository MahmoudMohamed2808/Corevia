<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenantId = app(TenantManager::class)->tenantId();

            if ($tenantId === null) {
                // Fail closed: no company context means no tenant-owned rows.
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->qualifyColumn('tenant_id'), $tenantId);
        });

        static::creating(function (Model $model): void {
            if ($model->tenant_id !== null) {
                return;
            }

            $tenantId = app(TenantManager::class)->tenantId();

            if ($tenantId === null) {
                throw new RuntimeException('Cannot create a tenant-owned record without an active company.');
            }

            $model->tenant_id = $tenantId;
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
