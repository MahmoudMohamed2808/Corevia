<?php

namespace App\Filament\Clusters\Catalogue\Resources\ServiceCategories;

use App\Filament\Clusters\Catalogue\CatalogueCluster;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Pages\CreateServiceCategory;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Pages\EditServiceCategory;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Pages\ListServiceCategories;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\RelationManagers\ServicesRelationManager;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Schemas\ServiceCategoryForm;
use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Tables\ServiceCategoriesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\ServiceCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ServiceCategoryResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = ServiceCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = CatalogueCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ServiceCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ServicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceCategories::route('/'),
            'create' => CreateServiceCategory::route('/create'),
            'edit' => EditServiceCategory::route('/{record}/edit'),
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
        return auth()->user()?->can('service_categories.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('service_categories.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('service_categories.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('service_categories.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('service_categories.delete') ?? false;
    }
}
