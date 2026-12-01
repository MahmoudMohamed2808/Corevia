<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers;

use App\Enums\EtaStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EtaSubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'etaSubmissions';

    /**
     * Submissions are produced by EtaService; this manager is read-only.
     */
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('eta_reference')
            ->columns([
                TextColumn::make('document_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('attempt_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof EtaStatus
                        ? $state->color()
                        : EtaStatus::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('http_status')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('eta_reference')
                    ->searchable(),
                TextColumn::make('error_code')
                    ->searchable(),
                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
