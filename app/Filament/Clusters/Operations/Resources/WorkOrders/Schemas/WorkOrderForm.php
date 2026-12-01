<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\Schemas;

use App\Enums\Priority;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class WorkOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('status')
                    ->label('Status (managed by the workflow)')
                    ->badge()
                    ->formatStateUsing(fn (WorkOrderStatus|string|null $state): ?string => $state instanceof WorkOrderStatus
                        ? $state->label()
                        : ($state === null ? null : (WorkOrderStatus::labels()[$state] ?? $state)))
                    ->color(fn (WorkOrderStatus|string|null $state): string => $state instanceof WorkOrderStatus
                        ? $state->color()
                        : (WorkOrderStatus::colors()[$state] ?? 'gray')),
                Select::make('booking_id')
                    ->relationship('booking', 'booking_number')
                    ->searchable()
                    ->default(null),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('customer_site_id')
                    ->relationship('site', 'name')
                    ->searchable()
                    ->default(null),
                Select::make('asset_id')
                    ->relationship('asset', 'name')
                    ->searchable()
                    ->default(null),
                Select::make('customer_agreement_id')
                    ->relationship('agreement', 'title')
                    ->searchable()
                    ->default(null),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('service_id')
                    ->relationship('service', 'name')
                    ->searchable()
                    ->default(null),
                TextInput::make('service_package_id')
                    ->numeric()
                    ->default(null),
                Select::make('work_type')
                    ->options(WorkOrderType::labels())
                    ->default(WorkOrderType::Repair->value)
                    ->required(),
                Select::make('priority')
                    ->options(Priority::labels())
                    ->default(Priority::Normal->value)
                    ->required(),
                TextInput::make('source')
                    ->required()
                    ->default('MANUAL'),
                Toggle::make('is_warranty')
                    ->required(),
                DateTimePicker::make('sla_due_at'),
                DateTimePicker::make('scheduled_start_at'),
                DateTimePicker::make('scheduled_end_at'),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('internal_note')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
