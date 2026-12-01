<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers;

use App\Enums\PaymentStatus;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('payment_number')
            ->columns([
                TextColumn::make('payment_number')
                    ->searchable(),
                TextColumn::make('method')
                    ->badge()
                    ->searchable(),
                TextColumn::make('pivot.amount')
                    ->money('EGP'),
                TextColumn::make('received_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof PaymentStatus
                        ? $state->color()
                        : PaymentStatus::tryFrom((string) $state)?->color())
                    ->searchable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        TextInput::make('amount')
                            ->numeric()
                            ->prefix('EGP')
                            ->required(),
                    ]),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                DetachBulkAction::make(),
            ]);
    }
}
