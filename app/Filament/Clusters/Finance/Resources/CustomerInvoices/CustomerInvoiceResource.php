<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices;

use App\Enums\InvoiceStatus;
use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages\CreateCustomerInvoice;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages\EditCustomerInvoice;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages\ListCustomerInvoices;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers\AttachmentsRelationManager;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers\EtaSubmissionsRelationManager;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers\LinesRelationManager;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers\PaymentsRelationManager;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\Schemas\CustomerInvoiceForm;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\Tables\CustomerInvoicesTable;
use App\Filament\Concerns\ScopedToBranch;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\CustomerInvoice;
use App\Services\Support\TenantManager;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomerInvoiceResource extends Resource
{
    use ScopedToBranch, ScopedToTenant {
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = CustomerInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'document_number';

    protected static string $module = 'customer_invoices';

    /**
     * The tenant trait starts from the base resource query. The branch trait's
     * constraint is applied on top of it (its own method would restart from
     * the base query and drop the tenant scope).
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
        return CustomerInvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomerInvoicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
            PaymentsRelationManager::class,
            EtaSubmissionsRelationManager::class,
            AttachmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerInvoices::route('/'),
            'create' => CreateCustomerInvoice::route('/create'),
            'edit' => EditCustomerInvoice::route('/{record}/edit'),
        ];
    }

    protected static function hasPermission(string $action): bool
    {
        if (! in_array($action, PermissionCatalogue::MODULES[static::$module] ?? [], true)) {
            return false;
        }

        return auth()->user()?->can(static::$module.'.'.$action) === true;
    }

    public static function isDraft(Model $record): bool
    {
        $status = $record->getAttribute('status');

        if ($status instanceof InvoiceStatus) {
            return $status === InvoiceStatus::Draft;
        }

        return $status === InvoiceStatus::Draft->value;
    }

    public static function canViewAny(): bool
    {
        return static::hasPermission('view');
    }

    public static function canCreate(): bool
    {
        return static::hasPermission('create');
    }

    public static function canView(Model $record): bool
    {
        return static::hasPermission('view');
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasPermission('update') && static::isDraft($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasPermission('delete') && static::isDraft($record);
    }
}
