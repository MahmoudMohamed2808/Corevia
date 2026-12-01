<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\RelationManagers;

use App\Enums\InspectionResult;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InspectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'inspections';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('inspection_type')
                    ->required()
                    ->default('PERIODIC'),
                DateTimePicker::make('inspected_at')
                    ->required(),
                Select::make('result')
                    ->options(InspectionResult::labels())
                    ->required(),
                TextInput::make('inspected_by_employee_id')
                    ->integer(),
                Textarea::make('findings')
                    ->columnSpanFull(),
                DatePicker::make('next_due_at'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('inspection_type')
            ->columns([
                TextColumn::make('inspection_type')
                    ->badge(),
                TextColumn::make('inspected_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('result')
                    ->badge()
                    ->color(fn ($state): string => $state instanceof InspectionResult ? $state->color() : 'gray'),
                TextColumn::make('next_due_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('findings')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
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
