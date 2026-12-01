<?php

namespace App\Filament\Clusters\Catalogue\Resources\Services;

use App\Filament\Clusters\Catalogue\CatalogueCluster;
use App\Filament\Clusters\Catalogue\Resources\Services\Pages\CreateService;
use App\Filament\Clusters\Catalogue\Resources\Services\Pages\EditService;
use App\Filament\Clusters\Catalogue\Resources\Services\Pages\ListServices;
use App\Filament\Clusters\Catalogue\Resources\Services\RelationManagers\ChecklistTemplatesRelationManager;
use App\Filament\Clusters\Catalogue\Resources\Services\RelationManagers\PackagesRelationManager;
use App\Filament\Clusters\Catalogue\Resources\Services\RelationManagers\PricesRelationManager;
use App\Filament\Clusters\Catalogue\Resources\Services\Schemas\ServiceForm;
use App\Filament\Clusters\Catalogue\Resources\Services\Tables\ServicesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Service;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ServiceResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = CatalogueCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PricesRelationManager::class,
            PackagesRelationManager::class,
            ChecklistTemplatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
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
        return auth()->user()?->can('services.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('services.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('services.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('services.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('services.delete') ?? false;
    }
}
