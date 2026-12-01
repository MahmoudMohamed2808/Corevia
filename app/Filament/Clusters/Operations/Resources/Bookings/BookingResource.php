<?php

namespace App\Filament\Clusters\Operations\Resources\Bookings;

use App\Filament\Clusters\Operations\OperationsCluster;
use App\Filament\Clusters\Operations\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Clusters\Operations\Resources\Bookings\Pages\EditBooking;
use App\Filament\Clusters\Operations\Resources\Bookings\Pages\ListBookings;
use App\Filament\Clusters\Operations\Resources\Bookings\RelationManagers\ApprovalsRelationManager;
use App\Filament\Clusters\Operations\Resources\Bookings\RelationManagers\AssignmentsRelationManager;
use App\Filament\Clusters\Operations\Resources\Bookings\RelationManagers\StatusHistoryRelationManager;
use App\Filament\Clusters\Operations\Resources\Bookings\Schemas\BookingForm;
use App\Filament\Clusters\Operations\Resources\Bookings\Tables\BookingsTable;
use App\Filament\Concerns\ScopedToBranch;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Booking;
use App\Services\Support\TenantManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BookingResource extends Resource
{
    use ScopedToBranch, ScopedToTenant {
        ScopedToTenant::getEloquentQuery insteadof ScopedToBranch;
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = OperationsCluster::class;

    protected static ?string $recordTitleAttribute = 'booking_number';

    /**
     * The tenant trait starts from the base resource query. The branch
     * constraint is applied on top of it; using both traits' methods directly
     * would restart from the base query and drop the tenant scope.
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
        return BookingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StatusHistoryRelationManager::class,
            ApprovalsRelationManager::class,
            AssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'create' => CreateBooking::route('/create'),
            'edit' => EditBooking::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('bookings.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('bookings.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('bookings.create') ?? false;
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('bookings.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('bookings.delete') ?? false;
    }
}
