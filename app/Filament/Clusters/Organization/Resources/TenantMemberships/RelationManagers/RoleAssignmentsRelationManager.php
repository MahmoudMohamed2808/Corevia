<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships\RelationManagers;

use App\Enums\ScopeType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoleAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'roleAssignments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('role_id')
                    ->relationship('role', 'name')
                    ->required(),
                Select::make('scope_type')
                    ->options(ScopeType::labels())
                    ->required(),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->default(null),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('role.name')
                    ->searchable(),
                TextColumn::make('scope_type')
                    ->badge()
                    ->formatStateUsing(fn (ScopeType|string|null $state): ?string => $state instanceof ScopeType
                        ? $state->label()
                        : ($state === null ? null : (ScopeType::labels()[$state] ?? $state)))
                    ->color(fn (ScopeType|string|null $state): string => $state instanceof ScopeType
                        ? $state->color()
                        : (ScopeType::colors()[$state] ?? 'gray')),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('revoked_at')
                    ->dateTime()
                    ->sortable()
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
