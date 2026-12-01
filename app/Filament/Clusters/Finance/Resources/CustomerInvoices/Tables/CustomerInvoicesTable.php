<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\Tables;

use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use App\Enums\InvoiceStatus;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\CustomerInvoiceResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomerInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_number')
                    ->searchable(),
                TextColumn::make('document_type')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof DocumentType
                        ? $state->color()
                        : DocumentType::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('parent.document_number')
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('currency_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('exchange_rate')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('subtotal')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('discount_total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('tax_total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('base_total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('balance')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof InvoiceStatus
                        ? $state->color()
                        : InvoiceStatus::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('issue_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('eta_status')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof EtaStatus
                        ? $state->color()
                        : EtaStatus::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('notes')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(InvoiceStatus::class),
                SelectFilter::make('document_type')
                    ->options(DocumentType::class),
                SelectFilter::make('customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('branch')
                    ->relationship('branch', 'name')
                    ->preload(),
                Filter::make('issue_date')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('issue_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('issue_date', '<=', $date));
                    }),
                Filter::make('due_date')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('due_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('due_date', '<=', $date));
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Model $record): bool => CustomerInvoiceResource::isDraft($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
