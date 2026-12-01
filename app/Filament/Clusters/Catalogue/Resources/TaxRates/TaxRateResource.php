<?php

namespace App\Filament\Clusters\Catalogue\Resources\TaxRates;

use App\Filament\Clusters\Catalogue\CatalogueCluster;
use App\Filament\Clusters\Catalogue\Resources\TaxRates\Pages\CreateTaxRate;
use App\Filament\Clusters\Catalogue\Resources\TaxRates\Pages\EditTaxRate;
use App\Filament\Clusters\Catalogue\Resources\TaxRates\Pages\ListTaxRates;
use App\Filament\Clusters\Catalogue\Resources\TaxRates\Schemas\TaxRateForm;
use App\Filament\Clusters\Catalogue\Resources\TaxRates\Tables\TaxRatesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\TaxRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TaxRateResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = TaxRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = CatalogueCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TaxRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TaxRatesTable::configure($table);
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
            'index' => ListTaxRates::route('/'),
            'create' => CreateTaxRate::route('/create'),
            'edit' => EditTaxRate::route('/{record}/edit'),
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
        return auth()->user()?->can('tax_rates.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('tax_rates.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('tax_rates.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('tax_rates.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('tax_rates.delete') ?? false;
    }
}
