<?php

namespace App\Filament\Clusters\System\Resources\AuditLogs;

use App\Filament\Clusters\System\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Clusters\System\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Filament\Clusters\System\Resources\AuditLogs\Schemas\AuditLogForm;
use App\Filament\Clusters\System\Resources\AuditLogs\Tables\AuditLogsTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'action';

    public static function form(Schema $schema): Schema
    {
        return AuditLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AuditLogsTable::configure($table);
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
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('audit_logs.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('audit_logs.view') ?? false;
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
