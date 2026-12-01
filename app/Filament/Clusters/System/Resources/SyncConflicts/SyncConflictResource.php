<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts;

use App\Filament\Clusters\System\Resources\SyncConflicts\Pages\ListSyncConflicts;
use App\Filament\Clusters\System\Resources\SyncConflicts\Pages\ViewSyncConflict;
use App\Filament\Clusters\System\Resources\SyncConflicts\Schemas\SyncConflictForm;
use App\Filament\Clusters\System\Resources\SyncConflicts\Tables\SyncConflictsTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\SyncConflict;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SyncConflictResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = SyncConflict::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'entity_public_id';

    public static function form(Schema $schema): Schema
    {
        return SyncConflictForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SyncConflictsTable::configure($table);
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
            'index' => ListSyncConflicts::route('/'),
            'view' => ViewSyncConflict::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('sync_conflicts.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('sync_conflicts.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
