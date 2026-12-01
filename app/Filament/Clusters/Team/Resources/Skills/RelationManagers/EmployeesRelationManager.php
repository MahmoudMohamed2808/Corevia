<?php

namespace App\Filament\Clusters\Team\Resources\Skills\RelationManagers;

use App\Enums\ProficiencyLevel;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesRelationManager extends RelationManager
{
    protected static string $relationship = 'employees';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('proficiency_level')
                    ->options(ProficiencyLevel::labels())
                    ->required(),
                TextInput::make('experience_months')
                    ->numeric()
                    ->default(null),
                Toggle::make('is_verified')
                    ->required(),
                DatePicker::make('valid_until'),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('display_name')
            ->columns([
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('employee_code')
                    ->searchable(),
                TextColumn::make('pivot.proficiency_level')
                    ->badge()
                    ->formatStateUsing(fn (string|ProficiencyLevel|null $state): ?string => $state instanceof ProficiencyLevel
                        ? $state->label()
                        : ($state === null ? null : (ProficiencyLevel::labels()[$state] ?? $state)))
                    ->color(fn (string|ProficiencyLevel|null $state): string => $state instanceof ProficiencyLevel
                        ? $state->color()
                        : (ProficiencyLevel::colors()[$state] ?? 'gray')),
                TextColumn::make('pivot.experience_months')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('pivot.is_verified')
                    ->boolean(),
                TextColumn::make('pivot.valid_until')
                    ->date()
                    ->sortable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ])
            ->toolbarActions([
                DetachBulkAction::make(),
            ]);
    }
}
