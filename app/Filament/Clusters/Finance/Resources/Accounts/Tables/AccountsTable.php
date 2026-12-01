<?php

namespace App\Filament\Clusters\Finance\Resources\Accounts\Tables;

use App\Enums\AccountType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('parent.name')
                    ->searchable(),
                TextColumn::make('account_type')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof AccountType
                        ? $state->color()
                        : AccountType::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('normal_balance')
                    ->badge()
                    ->searchable(),
                IconColumn::make('is_control')
                    ->boolean(),
                IconColumn::make('is_postable')
                    ->boolean(),
                TextColumn::make('currency_id')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('description')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('account_type')
                    ->options(AccountType::class),
                SelectFilter::make('normal_balance')
                    ->options([
                        'DEBIT' => 'Debit',
                        'CREDIT' => 'Credit',
                    ]),
                SelectFilter::make('parent')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
