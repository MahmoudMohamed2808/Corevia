<?php

namespace App\Filament\Clusters\Assets\Resources\Assets;

use App\Filament\Clusters\Assets\AssetsCluster;
use App\Filament\Clusters\Assets\Resources\Assets\Pages\CreateAsset;
use App\Filament\Clusters\Assets\Resources\Assets\Pages\EditAsset;
use App\Filament\Clusters\Assets\Resources\Assets\Pages\ListAssets;
use App\Filament\Clusters\Assets\Resources\Assets\RelationManagers\InspectionsRelationManager;
use App\Filament\Clusters\Assets\Resources\Assets\RelationManagers\LifecycleEventsRelationManager;
use App\Filament\Clusters\Assets\Resources\Assets\RelationManagers\MaintenancePlansRelationManager;
use App\Filament\Clusters\Assets\Resources\Assets\RelationManagers\WarrantiesRelationManager;
use App\Filament\Clusters\Assets\Resources\Assets\RelationManagers\WorkOrdersRelationManager;
use App\Filament\Clusters\Assets\Resources\Assets\Schemas\AssetForm;
use App\Filament\Clusters\Assets\Resources\Assets\Tables\AssetsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Asset;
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

class AssetResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = AssetsCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return AssetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            WarrantiesRelationManager::class,
            InspectionsRelationManager::class,
            MaintenancePlansRelationManager::class,
            LifecycleEventsRelationManager::class,
            WorkOrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssets::route('/'),
            'create' => CreateAsset::route('/create'),
            'edit' => EditAsset::route('/{record}/edit'),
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
        return auth()->user()?->can('assets.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('assets.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('assets.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('assets.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('assets.delete') === true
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
