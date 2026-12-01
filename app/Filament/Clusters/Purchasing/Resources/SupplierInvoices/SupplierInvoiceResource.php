<?php

namespace App\Filament\Clusters\Purchasing\Resources\SupplierInvoices;

use App\Filament\Clusters\Purchasing\PurchasingCluster;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages\CreateSupplierInvoice;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages\EditSupplierInvoice;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages\ListSupplierInvoices;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\RelationManagers\ItemsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\RelationManagers\PaymentsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Schemas\SupplierInvoiceForm;
use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Tables\SupplierInvoicesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\SupplierInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SupplierInvoiceResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = SupplierInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = PurchasingCluster::class;

    protected static ?string $recordTitleAttribute = 'supplier_invoice_number';

    public static function form(Schema $schema): Schema
    {
        return SupplierInvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupplierInvoicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupplierInvoices::route('/'),
            'create' => CreateSupplierInvoice::route('/create'),
            'edit' => EditSupplierInvoice::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('supplier_invoices.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('supplier_invoices.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('supplier_invoices.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('supplier_invoices.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('supplier_invoices.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('supplier_invoices.delete') ?? false;
    }
}
