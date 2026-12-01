<?php

namespace App\Filament\Clusters\Assets\Resources\Manufacturers;

use App\Filament\Clusters\Assets\AssetsCluster;
use App\Filament\Clusters\Assets\Resources\Manufacturers\Pages\CreateManufacturer;
use App\Filament\Clusters\Assets\Resources\Manufacturers\Pages\EditManufacturer;
use App\Filament\Clusters\Assets\Resources\Manufacturers\Pages\ListManufacturers;
use App\Filament\Clusters\Assets\Resources\Manufacturers\RelationManagers\AssetsRelationManager;
use App\Filament\Clusters\Assets\Resources\Manufacturers\RelationManagers\ModelsRelationManager;
use App\Filament\Clusters\Assets\Resources\Manufacturers\Schemas\ManufacturerForm;
use App\Filament\Clusters\Assets\Resources\Manufacturers\Tables\ManufacturersTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Manufacturer;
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

class ManufacturerResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Manufacturer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = AssetsCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ManufacturerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ManufacturersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ModelsRelationManager::class,
            AssetsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListManufacturers::route('/'),
            'create' => CreateManufacturer::route('/create'),
            'edit' => EditManufacturer::route('/{record}/edit'),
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
        return auth()->user()?->can('manufacturers.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('manufacturers.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('manufacturers.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('manufacturers.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('manufacturers.delete') === true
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
