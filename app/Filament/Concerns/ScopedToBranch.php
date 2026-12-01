<?php

namespace App\Filament\Concerns;

use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the active branch scope to resources whose table has branch_id.
 * The domain models already use the BranchScoped global scope where applicable.
 */
trait ScopedToBranch
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! in_array('branch_id', $query->getModel()->getFillable(), true)
            && ! $query->getModel()->getConnection()->getSchemaBuilder()->hasColumn($query->getModel()->getTable(), 'branch_id')
        ) {
            return $query;
        }

        $branchIds = app(TenantManager::class)->branchIds()->all();

        if ($branchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->qualifyColumn('branch_id'), $branchIds);
    }
}
