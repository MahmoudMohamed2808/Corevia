<?php

namespace App\Filament\Clusters\Finance\Resources\Accounts\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    /**
     * Journal lines are posted through JournalEntry; this manager is read-only
     * so an account view cannot unbalance an entry.
     */
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('line_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('entry.entry_number')
                    ->searchable(),
                TextColumn::make('entry.entry_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('debit_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('credit_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('description')
                    ->searchable(),
            ]);
    }
}
