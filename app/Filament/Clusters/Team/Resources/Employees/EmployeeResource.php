<?php

namespace App\Filament\Clusters\Team\Resources\Employees;

use App\Filament\Clusters\Team\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Clusters\Team\Resources\Employees\Pages\EditEmployee;
use App\Filament\Clusters\Team\Resources\Employees\Pages\ListEmployees;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\BranchAssignmentsRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\CertificationsRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\LeavesRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\ShiftAssignmentsRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\SkillsRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\SpecialtiesRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\RelationManagers\WorkSchedulesRelationManager;
use App\Filament\Clusters\Team\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Clusters\Team\Resources\Employees\Tables\EmployeesTable;
use App\Filament\Clusters\Team\TeamCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Employee;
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

class EmployeeResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = TeamCluster::class;

    protected static ?string $recordTitleAttribute = 'display_name';

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            BranchAssignmentsRelationManager::class,
            SkillsRelationManager::class,
            SpecialtiesRelationManager::class,
            CertificationsRelationManager::class,
            WorkSchedulesRelationManager::class,
            ShiftAssignmentsRelationManager::class,
            LeavesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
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
        return auth()->user()?->can('employees.view') === true
            || static::isPlatformAdmin();
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('employees.view') === true
            || static::isPlatformAdmin();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('employees.create') === true
            || static::isPlatformAdmin();
    }

    public static function canUpdate($record): bool
    {
        return auth()->user()?->can('employees.update') === true
            || static::isPlatformAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('employees.delete') === true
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
