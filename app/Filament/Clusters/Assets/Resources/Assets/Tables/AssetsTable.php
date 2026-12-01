<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\Tables;

use App\Enums\AssetStatus;
use App\Enums\OwnershipType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class AssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('asset_code')
                    ->label('Code')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->searchable(),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable(),
                TextColumn::make('model.name')
                    ->label('Model')
                    ->searchable(),
                TextColumn::make('serial_number')
                    ->searchable(),
                TextColumn::make('ownership')
                    ->badge()
                    ->color(fn ($state): string => $state instanceof OwnershipType ? $state->color() : 'gray')
                    ->searchable(),
                TextColumn::make('location_note')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('installed_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('purchased_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('purchase_cost')
                    ->money()
                    ->sortable(),
                TextColumn::make('warranty_starts_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('warranty_ends_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('expected_life_months')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => $state instanceof AssetStatus ? $state->color() : 'gray')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AssetStatus::labels()),
                SelectFilter::make('ownership')
                    ->options(OwnershipType::labels()),
                SelectFilter::make('asset_category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
