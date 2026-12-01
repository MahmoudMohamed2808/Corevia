<?php

namespace App\Models\Concerns;

use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;

trait BranchScoped
{
    protected static function bootBranchScoped(): void
    {
        static::addGlobalScope('branch', function (Builder $builder): void {
            $builder->getModel()->scopeVisibleToBranches($builder);
        });
    }

    /**
     * Restrict a query to the branches of the current company that the active
     * identity is allowed to see.
     *
     * @param  array<int, int>|null  $branchIds
     */
    public function scopeVisibleToBranches(Builder $query, ?array $branchIds = null): Builder
    {
        $branchIds ??= app(TenantManager::class)->branchIds()->all();

        if ($branchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->qualifyColumn('branch_id'), $branchIds);
    }
}
