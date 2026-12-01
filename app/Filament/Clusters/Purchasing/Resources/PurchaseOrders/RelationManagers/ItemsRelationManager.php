<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('purchase_orders.view') ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('variant_id')
                    ->relationship('variant', 'sku')
                    ->searchable()
                    ->preload(),
                TextInput::make('description'),
                TextInput::make('quantity_ordered')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('unit_cost')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('discount_amount')
                    ->numeric()
                    ->default(0),
                TextInput::make('tax_rate_id')
                    ->numeric(),
                TextInput::make('tax_percent')
                    ->numeric()
                    ->default(0),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('product.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity_ordered')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('quantity_received')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unit_cost')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('discount_amount')
                    ->money('EGP')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tax_amount')
                    ->money('EGP')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('line_total')
                    ->money('EGP')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function canCreate(): bool
    {
        return auth()->user()?->can('purchase_orders.update') ?? false;
    }

    protected function canEdit(Model $record): bool
    {
        return auth()->user()?->can('purchase_orders.update') ?? false;
    }

    protected function canDelete(Model $record): bool
    {
        return auth()->user()?->can('purchase_orders.delete') ?? false;
    }

    protected function canDeleteAny(): bool
    {
        return auth()->user()?->can('purchase_orders.delete') ?? false;
    }
}
