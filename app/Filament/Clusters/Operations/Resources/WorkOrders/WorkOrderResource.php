<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders;

use App\Filament\Clusters\Operations\OperationsCluster;
use App\Filament\Clusters\Operations\Resources\WorkOrders\Pages\CreateWorkOrder;
use App\Filament\Clusters\Operations\Resources\WorkOrders\Pages\EditWorkOrder;
use App\Filament\Clusters\Operations\Resources\WorkOrders\Pages\ListWorkOrders;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\ApprovalsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\AssignmentsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\DiagnosticsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\ItemsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\MaterialsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\ReportsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers\VisitsRelationManager;
use App\Filament\Clusters\Operations\Resources\WorkOrders\Schemas\WorkOrderForm;
use App\Filament\Clusters\Operations\Resources\WorkOrders\Tables\WorkOrdersTable;
use App\Filament\Concerns\ScopedToBranch;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\WorkOrder;
use App\Services\Support\TenantManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkOrderResource extends Resource
{
    use ScopedToBranch, ScopedToTenant {
        ScopedToTenant::getEloquentQuery insteadof ScopedToBranch;
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = WorkOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = OperationsCluster::class;

    protected static ?string $recordTitleAttribute = 'work_order_number';

    /**
     * The tenant trait starts from the base resource query. The branch
     * constraint is applied on top of it; using both traits' methods directly
     * would restart from the base query and drop the tenant scope.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = static::getTenantScopedEloquentQuery();
        $branchIds = app(TenantManager::class)->branchIds()->all();

        if ($branchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->qualifyColumn('branch_id'), $branchIds);
    }

    public static function form(Schema $schema): Schema
    {
        return WorkOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            AssignmentsRelationManager::class,
            VisitsRelationManager::class,
            MaterialsRelationManager::class,
            ApprovalsRelationManager::class,
            DiagnosticsRelationManager::class,
            ReportsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkOrders::route('/'),
            'create' => CreateWorkOrder::route('/create'),
            'edit' => EditWorkOrder::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('work_orders.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('work_orders.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('work_orders.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('work_orders.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('work_orders.delete') ?? false;
    }
}
