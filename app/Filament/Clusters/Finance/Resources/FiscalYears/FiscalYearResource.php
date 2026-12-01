<?php

namespace App\Filament\Clusters\Finance\Resources\FiscalYears;

use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\FiscalYears\Pages\CreateFiscalYear;
use App\Filament\Clusters\Finance\Resources\FiscalYears\Pages\EditFiscalYear;
use App\Filament\Clusters\Finance\Resources\FiscalYears\Pages\ListFiscalYears;
use App\Filament\Clusters\Finance\Resources\FiscalYears\RelationManagers\PeriodsRelationManager;
use App\Filament\Clusters\Finance\Resources\FiscalYears\Schemas\FiscalYearForm;
use App\Filament\Clusters\Finance\Resources\FiscalYears\Tables\FiscalYearsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\FiscalYear;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class FiscalYearResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = FiscalYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string $module = 'fiscal_years';

    public static function form(Schema $schema): Schema
    {
        return FiscalYearForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FiscalYearsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PeriodsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFiscalYears::route('/'),
            'create' => CreateFiscalYear::route('/create'),
            'edit' => EditFiscalYear::route('/{record}/edit'),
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
