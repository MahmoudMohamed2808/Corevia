<?php

namespace App\Filament\Clusters\Finance\Resources\Accounts;

use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\Accounts\Pages\CreateAccount;
use App\Filament\Clusters\Finance\Resources\Accounts\Pages\EditAccount;
use App\Filament\Clusters\Finance\Resources\Accounts\Pages\ListAccounts;
use App\Filament\Clusters\Finance\Resources\Accounts\RelationManagers\LinesRelationManager;
use App\Filament\Clusters\Finance\Resources\Accounts\Schemas\AccountForm;
use App\Filament\Clusters\Finance\Resources\Accounts\Tables\AccountsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Account;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AccountResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Account::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string $module = 'accounts';

    public static function form(Schema $schema): Schema
    {
        return AccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AccountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccounts::route('/'),
            'create' => CreateAccount::route('/create'),
            'edit' => EditAccount::route('/{record}/edit'),
        ];
    }

    protected static function hasPermission(string $action): bool
    {
        if (! in_array($action, PermissionCatalogue::MODULES[static::$module] ?? [], true)) {
            return false;
        }

        return auth()->user()?->can(static::$module.'.'.$action) === true;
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
        return static::hasPermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasPermission('delete');
    }
}
