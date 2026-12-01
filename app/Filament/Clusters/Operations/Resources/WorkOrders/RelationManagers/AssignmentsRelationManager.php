<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'display_name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('assignment_role')
                    ->options([
                        'LEAD' => 'Lead',
                        'ASSISTANT' => 'Assistant',
                    ])
                    ->default('LEAD')
                    ->required(),
                Select::make('status')
                    ->options([
                        'ASSIGNED' => 'Assigned',
                        'ACCEPTED' => 'Accepted',
                        'DECLINED' => 'Declined',
                        'COMPLETED' => 'Completed',
                    ])
                    ->default('ASSIGNED')
                    ->required(),
                DateTimePicker::make('assigned_at')
                    ->required(),
                TextInput::make('notes')
                    ->default(null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('employee.display_name')
            ->columns([
                TextColumn::make('employee.display_name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assignment_role')
                    ->badge()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('assigned_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('responded_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ended_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'ASSIGNED' => 'Assigned',
                        'ACCEPTED' => 'Accepted',
                        'DECLINED' => 'Declined',
                        'COMPLETED' => 'Completed',
                    ]),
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
