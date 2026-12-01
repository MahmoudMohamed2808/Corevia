<?php

namespace App\Filament\Clusters\System\Resources\Attachments;

use App\Filament\Clusters\System\Resources\Attachments\Pages\CreateAttachment;
use App\Filament\Clusters\System\Resources\Attachments\Pages\ListAttachments;
use App\Filament\Clusters\System\Resources\Attachments\Schemas\AttachmentForm;
use App\Filament\Clusters\System\Resources\Attachments\Tables\AttachmentsTable;
use App\Filament\Clusters\System\SystemCluster;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\Attachment;
use App\Services\Support\TenantManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttachmentResource extends Resource
{
    use ScopedToTenant {
        ScopedToTenant::getEloquentQuery as getTenantScopedEloquentQuery;
    }

    protected static ?string $model = Attachment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = SystemCluster::class;

    protected static ?string $recordTitleAttribute = 'original_name';

    public static function form(Schema $schema): Schema
    {
        return AttachmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttachmentsTable::configure($table);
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
            'index' => ListAttachments::route('/'),
            'create' => CreateAttachment::route('/create'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * The tenant and branch concerns both call `parent::getEloquentQuery()`,
     * so they cannot be chained as traits; apply both scopes here instead.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = static::getTenantScopedEloquentQuery();
        $branchIds = app(TenantManager::class)->branchIds()->all();

        if ($branchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->qualifyColumn('branch_id'), $branchIds);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('attachments.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('attachments.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('attachments.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('attachments.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('attachments.delete') ?? false;
    }
}
