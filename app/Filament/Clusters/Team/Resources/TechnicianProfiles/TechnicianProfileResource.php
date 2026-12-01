<?php

namespace App\Filament\Clusters\Team\Resources\TechnicianProfiles;

use App\Filament\Clusters\Team\Resources\TechnicianProfiles\Pages\CreateTechnicianProfile;
use App\Filament\Clusters\Team\Resources\TechnicianProfiles\Pages\EditTechnicianProfile;
use App\Filament\Clusters\Team\Resources\TechnicianProfiles\Pages\ListTechnicianProfiles;
use App\Filament\Clusters\Team\Resources\TechnicianProfiles\Schemas\TechnicianProfileForm;
use App\Filament\Clusters\Team\Resources\TechnicianProfiles\Tables\TechnicianProfilesTable;
use App\Filament\Clusters\Team\TeamCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\TechnicianProfile;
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

class TechnicianProfileResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = TechnicianProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = TeamCluster::class;

    protected static ?string $recordTitleAttribute = 'technician_code';

    public static function form(Schema $schema): Schema
    {
        return TechnicianProfileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TechnicianProfilesTable::configure($table);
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
            'index' => ListTechnicianProfiles::route('/'),
            'create' => CreateTechnicianProfile::route('/create'),
            'edit' => EditTechnicianProfile::route('/{record}/edit'),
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
        return auth()->user()?->can('technicians.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('technicians.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        // The catalogue only exposes "technicians.view" and "technicians.update";
        // creating a profile requires the same management capability as updating it.
        return auth()->user()?->can('technicians.update') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('technicians.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        // No dedicated "technicians.delete" code exists in the catalogue.
        return auth()->user()?->can('technicians.update') === true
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
