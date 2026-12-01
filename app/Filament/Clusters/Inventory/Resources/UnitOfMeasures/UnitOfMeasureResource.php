<?php

namespace App\Filament\Clusters\Inventory\Resources\UnitOfMeasures;

use App\Filament\Clusters\Inventory\InventoryCluster;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\Pages\CreateUnitOfMeasure;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\Pages\EditUnitOfMeasure;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\Pages\ListUnitOfMeasures;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\RelationManagers\ProductsRelationManager;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\Schemas\UnitOfMeasureForm;
use App\Filament\Clusters\Inventory\Resources\UnitOfMeasures\Tables\UnitOfMeasuresTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\UnitOfMeasure;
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

class UnitOfMeasureResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = UnitOfMeasure::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = InventoryCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return UnitOfMeasureForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnitOfMeasuresTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnitOfMeasures::route('/'),
            'create' => CreateUnitOfMeasure::route('/create'),
            'edit' => EditUnitOfMeasure::route('/{record}/edit'),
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
        return auth()->user()?->can('units_of_measure.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('units_of_measure.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('units_of_measure.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('units_of_measure.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('units_of_measure.delete') === true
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
