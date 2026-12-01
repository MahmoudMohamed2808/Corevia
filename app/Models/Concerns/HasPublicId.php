<?php

namespace App\Models\Concerns;

use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve route bindings inside the active company so a public id from
     * another tenant can never be addressed directly (prevents IDOR).
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): Builder
    {
        /** @var Builder $query */
        $query = parent::resolveRouteBindingQuery($query, $value, $field);

        if (in_array(BelongsToTenant::class, class_uses_recursive($this), true)) {
            $query->where(
                $this->qualifyColumn('tenant_id'),
                app(TenantManager::class)->tenantId(),
            );
        }

        return $query;
    }
}
