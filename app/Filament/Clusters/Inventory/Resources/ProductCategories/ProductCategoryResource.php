<?php

namespace App\Filament\Clusters\Inventory\Resources\ProductCategories;

use App\Filament\Clusters\Inventory\InventoryCluster;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\Pages\CreateProductCategory;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\Pages\EditProductCategory;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\Pages\ListProductCategories;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\RelationManagers\ProductsRelationManager;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\Schemas\ProductCategoryForm;
use App\Filament\Clusters\Inventory\Resources\ProductCategories\Tables\ProductCategoriesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\ProductCategory;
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

class ProductCategoryResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = InventoryCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ProductCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductCategoriesTable::configure($table);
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
            'index' => ListProductCategories::route('/'),
            'create' => CreateProductCategory::route('/create'),
            'edit' => EditProductCategory::route('/{record}/edit'),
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
        return auth()->user()?->can('product_categories.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('product_categories.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('product_categories.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('product_categories.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('product_categories.delete') === true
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
