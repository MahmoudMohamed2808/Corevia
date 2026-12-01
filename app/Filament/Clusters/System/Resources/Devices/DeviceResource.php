<?php

namespace App\Filament\Clusters\System\Resources\Devices;

use App\Filament\Clusters\System\Resources\Devices\Pages\EditDevice;
use App\Filament\Clusters\System\Resources\Devices\Pages\ListDevices;
use App\Filament\Clusters\System\Resources\Devices\RelationManagers\SyncBatchesRelationManager;
use App\Filament\Clusters\System\Resources\Devices\RelationManagers\SyncCursorsRelationManager;
use App\Filament\Clusters\System\Resources\Devices\Schemas\DeviceForm;
use App\Filament\Clusters\System\Resources\Devices\Tables\DevicesTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Device;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DeviceResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Device::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'device_name';

    public static function form(Schema $schema): Schema
    {
        return DeviceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DevicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SyncCursorsRelationManager::class,
            SyncBatchesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
            'edit' => EditDevice::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('devices.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('devices.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('devices.update') ?? false;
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
