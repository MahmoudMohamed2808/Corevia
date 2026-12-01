<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders;

use App\Filament\Clusters\Purchasing\PurchasingCluster;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Pages\EditPurchaseOrder;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers\InvoicesRelationManager;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers\ItemsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers\ReceiptsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Schemas\PurchaseOrderForm;
use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Tables\PurchaseOrdersTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\PurchaseOrder;
use App\Services\Support\TenantManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderResource extends Resource
{
    use ScopedToTenant {
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = PurchasingCluster::class;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function form(Schema $schema): Schema
    {
        return PurchaseOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchaseOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            ReceiptsRelationManager::class,
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'create' => CreatePurchaseOrder::route('/create'),
            'edit' => EditPurchaseOrder::route('/{record}/edit'),
        ];
    }

    /**
     * The tenant and branch concerns both call `parent::getEloquentQuery()`,
     * so they cannot be chained as traits; apply both scopes here instead.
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

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('purchase_orders.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('purchase_orders.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('purchase_orders.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('purchase_orders.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('purchase_orders.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('purchase_orders.delete') ?? false;
    }
}
