<?php

namespace App\Filament\Clusters\System\Resources\ApiClients;

use App\Filament\Clusters\System\Resources\ApiClients\Pages\CreateApiClient;
use App\Filament\Clusters\System\Resources\ApiClients\Pages\EditApiClient;
use App\Filament\Clusters\System\Resources\ApiClients\Pages\ListApiClients;
use App\Filament\Clusters\System\Resources\ApiClients\Schemas\ApiClientForm;
use App\Filament\Clusters\System\Resources\ApiClients\Tables\ApiClientsTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\ApiClient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ApiClientResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = ApiClient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ApiClientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApiClientsTable::configure($table);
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
            'index' => ListApiClients::route('/'),
            'create' => CreateApiClient::route('/create'),
            'edit' => EditApiClient::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('api_clients.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('api_clients.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('api_clients.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('api_clients.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('api_clients.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('api_clients.delete') ?? false;
    }
}
