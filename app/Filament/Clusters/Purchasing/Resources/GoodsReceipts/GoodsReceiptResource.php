<?php

namespace App\Filament\Clusters\Purchasing\Resources\GoodsReceipts;

use App\Filament\Clusters\Purchasing\PurchasingCluster;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Pages\CreateGoodsReceipt;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Pages\EditGoodsReceipt;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Pages\ListGoodsReceipts;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\RelationManagers\ItemsRelationManager;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Schemas\GoodsReceiptForm;
use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Tables\GoodsReceiptsTable;
use App\Filament\Concerns\ScopedToTenant;
use App\Models\GoodsReceipt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptResource extends Resource
{
    use ScopedToTenant;

    protected static ?string $model = GoodsReceipt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $cluster = PurchasingCluster::class;

    protected static ?string $recordTitleAttribute = 'receipt_number';

    public static function form(Schema $schema): Schema
    {
        return GoodsReceiptForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GoodsReceiptsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoodsReceipts::route('/'),
            'create' => CreateGoodsReceipt::route('/create'),
            'edit' => EditGoodsReceipt::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('goods_receipts.view') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('goods_receipts.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('goods_receipts.create') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('goods_receipts.update') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('goods_receipts.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('goods_receipts.delete') ?? false;
    }
}
