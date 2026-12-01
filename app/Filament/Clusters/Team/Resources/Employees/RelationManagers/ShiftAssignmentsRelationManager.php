<?php

namespace App\Filament\Clusters\Team\Resources\Employees\RelationManagers;

use App\Enums\ShiftStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ShiftAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'shiftAssignments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('shift_date')
                    ->required(),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->required(),
                Select::make('shift_template_id')
                    ->relationship('template', 'name')
                    ->default(null),
                DateTimePicker::make('scheduled_start_at')
                    ->required(),
                DateTimePicker::make('scheduled_end_at')
                    ->required(),
                Select::make('status')
                    ->options(ShiftStatus::labels())
                    ->default('SCHEDULED')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('shift_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ShiftStatus|string|null $state): ?string => $state instanceof ShiftStatus
                        ? $state->label()
                        : ($state === null ? null : (ShiftStatus::labels()[$state] ?? $state)))
                    ->color(fn (ShiftStatus|string|null $state): string => $state instanceof ShiftStatus
                        ? $state->color()
                        : (ShiftStatus::colors()[$state] ?? 'gray')),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('template.name')
                    ->searchable(),
                TextColumn::make('scheduled_start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('scheduled_end_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ShiftStatus::labels()),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
