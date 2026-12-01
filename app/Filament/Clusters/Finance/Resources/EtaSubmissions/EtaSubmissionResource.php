<?php

namespace App\Filament\Clusters\Finance\Resources\EtaSubmissions;

use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\EtaSubmissions\Pages\ListEtaSubmissions;
use App\Filament\Clusters\Finance\Resources\EtaSubmissions\Pages\ViewEtaSubmission;
use App\Filament\Clusters\Finance\Resources\EtaSubmissions\Schemas\EtaSubmissionForm;
use App\Filament\Clusters\Finance\Resources\EtaSubmissions\Tables\EtaSubmissionsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\EtaSubmission;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EtaSubmissionResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = EtaSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'eta_uuid';

    protected static string $module = 'eta_submissions';

    public static function form(Schema $schema): Schema
    {
        return EtaSubmissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EtaSubmissionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * ETA submissions are written by EtaService only: the panel offers List
     * and View, never Create or Edit.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEtaSubmissions::route('/'),
            'view' => ViewEtaSubmission::route('/{record}'),
        ];
    }

    protected static function hasPermission(string $action): bool
    {
        if (! in_array($action, PermissionCatalogue::MODULES[static::$module] ?? [], true)) {
            return false;
        }

        return auth()->user()?->can(static::$module.'.'.$action) === true;
    }

    public static function canViewAny(): bool
    {
        return static::hasPermission('view');
    }

    public static function canCreate(): bool
    {
        return static::hasPermission('create');
    }

    public static function canView(Model $record): bool
    {
        return static::hasPermission('view');
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasPermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasPermission('delete');
    }
}
