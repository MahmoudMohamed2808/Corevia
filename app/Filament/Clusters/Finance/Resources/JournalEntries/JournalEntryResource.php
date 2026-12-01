<?php

namespace App\Filament\Clusters\Finance\Resources\JournalEntries;

use App\Filament\Clusters\Finance\FinanceCluster;
use App\Filament\Clusters\Finance\Resources\JournalEntries\Pages\CreateJournalEntry;
use App\Filament\Clusters\Finance\Resources\JournalEntries\Pages\EditJournalEntry;
use App\Filament\Clusters\Finance\Resources\JournalEntries\Pages\ListJournalEntries;
use App\Filament\Clusters\Finance\Resources\JournalEntries\RelationManagers\LinesRelationManager;
use App\Filament\Clusters\Finance\Resources\JournalEntries\Schemas\JournalEntryForm;
use App\Filament\Clusters\Finance\Resources\JournalEntries\Tables\JournalEntriesTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\JournalEntry;
use App\Support\PermissionCatalogue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class JournalEntryResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = JournalEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = FinanceCluster::class;

    protected static ?string $recordTitleAttribute = 'entry_number';

    protected static string $module = 'journal_entries';

    public static function form(Schema $schema): Schema
    {
        return JournalEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JournalEntriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalEntries::route('/'),
            'create' => CreateJournalEntry::route('/create'),
            'edit' => EditJournalEntry::route('/{record}/edit'),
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
