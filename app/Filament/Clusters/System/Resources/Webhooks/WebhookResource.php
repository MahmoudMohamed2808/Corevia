<?php

namespace App\Filament\Clusters\System\Resources\Webhooks;

use App\Filament\Clusters\System\Resources\Webhooks\Pages\CreateWebhook;
use App\Filament\Clusters\System\Resources\Webhooks\Pages\EditWebhook;
use App\Filament\Clusters\System\Resources\Webhooks\Pages\ListWebhooks;
use App\Filament\Clusters\System\Resources\Webhooks\RelationManagers\DeliveriesRelationManager;
use App\Filament\Clusters\System\Resources\Webhooks\Schemas\WebhookForm;
use App\Filament\Clusters\System\Resources\Webhooks\Tables\WebhooksTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Webhook;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WebhookResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = Webhook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return WebhookForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebhooksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DeliveriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhooks::route('/'),
            'create' => CreateWebhook::route('/create'),
            'edit' => EditWebhook::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('webhooks.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('webhooks.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('webhooks.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('webhooks.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('webhooks.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('webhooks.delete') ?? false;
    }
}
