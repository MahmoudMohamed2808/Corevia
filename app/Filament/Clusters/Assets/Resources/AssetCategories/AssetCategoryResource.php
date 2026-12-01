<?php

namespace App\Filament\Clusters\Assets\Resources\AssetCategories;

use App\Filament\Clusters\Assets\AssetsCluster;
use App\Filament\Clusters\Assets\Resources\AssetCategories\Pages\CreateAssetCategory;
use App\Filament\Clusters\Assets\Resources\AssetCategories\Pages\EditAssetCategory;
use App\Filament\Clusters\Assets\Resources\AssetCategories\Pages\ListAssetCategories;
use App\Filament\Clusters\Assets\Resources\AssetCategories\RelationManagers\AssetsRelationManager;
use App\Filament\Clusters\Assets\Resources\AssetCategories\RelationManagers\ChildrenRelationManager;
use App\Filament\Clusters\Assets\Resources\AssetCategories\Schemas\AssetCategoryForm;
use App\Filament\Clusters\Assets\Resources\AssetCategories\Tables\AssetCategoriesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\AssetCategory;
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

class AssetCategoryResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = AssetCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = AssetsCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return AssetCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssetCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AssetsRelationManager::class,
            ChildrenRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssetCategories::route('/'),
            'create' => CreateAssetCategory::route('/create'),
            'edit' => EditAssetCategory::route('/{record}/edit'),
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
        return auth()->user()?->can('asset_categories.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('asset_categories.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('asset_categories.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('asset_categories.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('asset_categories.delete') === true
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
