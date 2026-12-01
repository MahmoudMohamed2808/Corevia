<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships;

use App\Filament\Clusters\Organization\OrganizationCluster;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages\CreateTenantMembership;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages\EditTenantMembership;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages\ListTenantMemberships;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\RelationManagers\BranchAccessRelationManager;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\RelationManagers\RoleAssignmentsRelationManager;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\Schemas\TenantMembershipForm;
use App\Filament\Clusters\Organization\Resources\TenantMemberships\Tables\TenantMembershipsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\TenantMembership;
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

class TenantMembershipResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = TenantMembership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = OrganizationCluster::class;

    protected static ?string $recordTitleAttribute = 'membership_number';

    public static function form(Schema $schema): Schema
    {
        return TenantMembershipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TenantMembershipsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            BranchAccessRelationManager::class,
            RoleAssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTenantMemberships::route('/'),
            'create' => CreateTenantMembership::route('/create'),
            'edit' => EditTenantMembership::route('/{record}/edit'),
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
        return auth()->user()?->can('memberships.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('memberships.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('memberships.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('memberships.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('memberships.delete') === true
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
