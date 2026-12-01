<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\Tables;

use App\Enums\Priority;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('work_order_number')
                    ->label('Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable(),
                TextColumn::make('asset.name')
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('service.name')
                    ->searchable(),
                TextColumn::make('work_type')
                    ->badge()
                    ->formatStateUsing(fn (WorkOrderType|string|null $state): ?string => $state instanceof WorkOrderType
                        ? $state->label()
                        : ($state === null ? null : (WorkOrderType::labels()[$state] ?? $state)))
                    ->color(fn (WorkOrderType|string|null $state): string => $state instanceof WorkOrderType
                        ? $state->color()
                        : (WorkOrderType::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn (Priority|string|null $state): ?string => $state instanceof Priority
                        ? $state->label()
                        : ($state === null ? null : (Priority::labels()[$state] ?? $state)))
                    ->color(fn (Priority|string|null $state): string => $state instanceof Priority
                        ? $state->color()
                        : (Priority::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (WorkOrderStatus|string|null $state): ?string => $state instanceof WorkOrderStatus
                        ? $state->label()
                        : ($state === null ? null : (WorkOrderStatus::labels()[$state] ?? $state)))
                    ->color(fn (WorkOrderStatus|string|null $state): string => $state instanceof WorkOrderStatus
                        ? $state->color()
                        : (WorkOrderStatus::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('source')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_warranty')
                    ->boolean(),
                TextColumn::make('sla_due_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('scheduled_start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('scheduled_end_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(WorkOrderStatus::labels()),
                SelectFilter::make('priority')
                    ->options(Priority::labels()),
                SelectFilter::make('work_type')
                    ->options(WorkOrderType::labels()),
                SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_warranty'),
                Filter::make('scheduled_start_at')
                    ->label('Scheduled date range')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('scheduled_start_at', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('scheduled_start_at', '<=', $date),
                            );
                    }),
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
