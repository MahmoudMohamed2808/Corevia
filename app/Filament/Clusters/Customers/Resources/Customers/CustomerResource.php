<?php

namespace App\Filament\Clusters\Customers\Resources\Customers;

use App\Filament\Clusters\Customers\CustomersCluster;
use App\Filament\Clusters\Customers\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Clusters\Customers\Resources\Customers\Pages\EditCustomer;
use App\Filament\Clusters\Customers\Resources\Customers\Pages\ListCustomers;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\AgreementsRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\ContactsRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\InteractionsRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\NotesRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\PortalUsersRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\RelationManagers\SitesRelationManager;
use App\Filament\Clusters\Customers\Resources\Customers\Schemas\CustomerForm;
use App\Filament\Clusters\Customers\Resources\Customers\Tables\CustomersTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Customer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = CustomersCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ContactsRelationManager::class,
            SitesRelationManager::class,
            AddressesRelationManager::class,
            NotesRelationManager::class,
            InteractionsRelationManager::class,
            AgreementsRelationManager::class,
            PortalUsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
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
        return auth()->user()?->can('customers.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('customers.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('customers.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('customers.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('customers.delete') ?? false;
    }
}
