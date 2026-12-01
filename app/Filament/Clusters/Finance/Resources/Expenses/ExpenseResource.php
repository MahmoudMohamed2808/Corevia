<?php

namespace App\Filament\Clusters\Finance\Resources\Expenses;

use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Clusters\Finance\Resources\Expenses\Pages\EditExpense;
use App\Filament\Clusters\Finance\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Clusters\Finance\Resources\Expenses\Schemas\ExpenseForm;
use App\Filament\Clusters\Finance\Resources\Expenses\Tables\ExpensesTable;
use App\Filament\Concerns\ScopedToBranch;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Expense;
use App\Services\Support\TenantManager;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExpenseResource extends Resource
{
    use ScopedToBranch, ScopedToTenant {
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'expense_number';

    protected static string $module = 'expenses';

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
        return ExpenseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExpensesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'edit' => EditExpense::route('/{record}/edit'),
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
