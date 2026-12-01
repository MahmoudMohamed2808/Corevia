<?php

namespace App\Filament\Clusters\System\Resources\AuditLogs\Tables;

use App\Filament\Clusters\System\Resources\AuditLogs\AuditLogResource;
use App\Models\AuditLog;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('action')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('module')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('subject_type')
                    ->searchable(),
                TextColumn::make('subject_public_id')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('ip_address')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('action')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (AuditLog $record): string => AuditLogResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
