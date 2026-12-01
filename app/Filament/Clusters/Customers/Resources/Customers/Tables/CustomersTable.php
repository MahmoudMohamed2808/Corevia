<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\Tables;

use App\Enums\CustomerKind;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('legal_name')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('kind')
                    ->badge()
                    ->formatStateUsing(fn (CustomerKind|string|null $state): ?string => $state instanceof CustomerKind
                        ? $state->label()
                        : ($state === null ? null : (CustomerKind::labels()[$state] ?? $state)))
                    ->color(fn (CustomerKind|string|null $state): string => $state instanceof CustomerKind
                        ? $state->color()
                        : (CustomerKind::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('type.name')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('tax_registration_number')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('credit_limit')
                    ->money()
                    ->sortable(),
                TextColumn::make('payment_terms_days')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'ACTIVE',
                        'gray' => 'INACTIVE',
                        'danger' => 'BLOCKED',
                    ])
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->options(CustomerKind::labels()),
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'INACTIVE' => 'Inactive',
                        'BLOCKED' => 'Blocked',
                    ]),
                SelectFilter::make('customer_type_id')
                    ->label('Type')
                    ->relationship('type', 'name')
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
