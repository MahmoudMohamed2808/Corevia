<?php

namespace App\Filament\Clusters\Inventory\Resources\Warehouses;

use App\Filament\Clusters\Inventory\InventoryCluster;
use App\Filament\Clusters\Inventory\Resources\Warehouses\Pages\CreateWarehouse;
use App\Filament\Clusters\Inventory\Resources\Warehouses\Pages\EditWarehouse;
use App\Filament\Clusters\Inventory\Resources\Warehouses\Pages\ListWarehouses;
use App\Filament\Clusters\Inventory\Resources\Warehouses\RelationManagers\LocationsRelationManager;
use App\Filament\Clusters\Inventory\Resources\Warehouses\RelationManagers\StockBalancesRelationManager;
use App\Filament\Clusters\Inventory\Resources\Warehouses\RelationManagers\TransfersRelationManager;
use App\Filament\Clusters\Inventory\Resources\Warehouses\Schemas\WarehouseForm;
use App\Filament\Clusters\Inventory\Resources\Warehouses\Tables\WarehousesTable;
use App\Filament\Concerns\ScopedToBranch;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Warehouse;
use App\Services\Support\TenantManager;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WarehouseResource extends Resource
{
    use ScopedToBranch, ScopedToTenant {
        ScopedToTenant::getEloquentQuery insteadof ScopedToBranch;
        ScopedToBranch::getEloquentQuery as getBranchScopedEloquentQuery;
    }

    protected static ?string $model = Warehouse::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = InventoryCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return WarehouseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WarehousesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LocationsRelationManager::class,
            StockBalancesRelationManager::class,
            TransfersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarehouses::route('/'),
            'create' => CreateWarehouse::route('/create'),
            'edit' => EditWarehouse::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * Both scoping concerns declare getEloquentQuery(), so the branch-aware
     * implementation is aliased and composed with the tenant constraint here.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = static::getBranchScopedEloquentQuery();
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(
            $query->getModel()->qualifyColumn('tenant_id'),
            $tenantId,
        );
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouses.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('warehouses.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('warehouses.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('warehouses.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('warehouses.delete') === true
            || static::isPlatformAdmin();
    }

    /** Filament 5 checks edit authorization through canEdit(), not canUpdate(). */
    public static function canEdit(Model $record): bool
    {
        return static::canUpdate($record);
    }

    /** Filament 5 does not consult canDelete() when authorizing delete actions. */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied() || static::canDelete($record)) {
            return $response;
        }

        return Response::deny();
    }

    private static function isPlatformAdmin(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        foreach (PermissionCatalogue::platform() as $permission) {
            if ($user->can($permission['code'])) {
                return true;
            }
        }

        return false;
    }
}
