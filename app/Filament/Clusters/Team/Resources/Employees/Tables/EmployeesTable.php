<?php

namespace App\Filament\Clusters\Team\Resources\Employees\Tables;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_code')
                    ->searchable(),
                TextColumn::make('first_name')
                    ->searchable(),
                TextColumn::make('last_name')
                    ->searchable(),
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('job_title')
                    ->searchable(),
                TextColumn::make('membership.membership_number')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employment_type')
                    ->badge()
                    ->formatStateUsing(fn (EmploymentType|string|null $state): ?string => $state instanceof EmploymentType
                        ? $state->label()
                        : ($state === null ? null : (EmploymentType::labels()[$state] ?? $state)))
                    ->color(fn (EmploymentType|string|null $state): string => $state instanceof EmploymentType
                        ? $state->color()
                        : (EmploymentType::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('hire_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (EmployeeStatus|string|null $state): ?string => $state instanceof EmployeeStatus
                        ? $state->label()
                        : ($state === null ? null : (EmployeeStatus::labels()[$state] ?? $state)))
                    ->color(fn (EmployeeStatus|string|null $state): string => $state instanceof EmployeeStatus
                        ? $state->color()
                        : (EmployeeStatus::colors()[$state] ?? 'gray'))
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(EmployeeStatus::labels()),
                SelectFilter::make('employment_type')
                    ->options(EmploymentType::labels()),
                SelectFilter::make('branches')
                    ->relationship('branches', 'name')
                    ->label('Branch'),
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
