<?php

namespace App\Filament\Clusters\Purchasing\Resources\Suppliers;

use App\Filament\Clusters\Purchasing\PurchasingCluster;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers\ContactsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers\InvoicesRelationManager;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers\PaymentsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers\PurchaseOrdersRelationManager;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers\ReturnsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\Schemas\SupplierForm;
use App\Filament\Clusters\Purchasing\Resources\Suppliers\Tables\SuppliersTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Supplier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SupplierResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = PurchasingCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return SupplierForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SuppliersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ContactsRelationManager::class,
            PurchaseOrdersRelationManager::class,
            InvoicesRelationManager::class,
            PaymentsRelationManager::class,
            ReturnsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuppliers::route('/'),
            'create' => CreateSupplier::route('/create'),
            'edit' => EditSupplier::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('suppliers.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('suppliers.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('suppliers.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('suppliers.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('suppliers.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('suppliers.delete') ?? false;
    }
}
