<?php

namespace App\Filament\Clusters\Finance\Resources\EtaSubmissions\Tables;

use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EtaSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice.document_number')
                    ->searchable(),
                TextColumn::make('document_type')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof DocumentType
                        ? $state->color()
                        : DocumentType::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('attempt_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('http_status')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): ?string => $state instanceof EtaStatus
                        ? $state->color()
                        : EtaStatus::tryFrom((string) $state)?->color())
                    ->searchable(),
                TextColumn::make('eta_reference')
                    ->searchable(),
                TextColumn::make('error_code')
                    ->searchable(),
                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(EtaStatus::class),
                SelectFilter::make('document_type')
                    ->options(DocumentType::class),
                Filter::make('submitted_at')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
