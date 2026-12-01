<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts\Schemas;

use App\Enums\ConflictStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SyncConflictForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sync_operation_id')
                    ->numeric()
                    ->required(),
                TextInput::make('entity_type')
                    ->required(),
                TextInput::make('entity_public_id')
                    ->required(),
                TextInput::make('conflict_type')
                    ->required(),
                Textarea::make('server_snapshot')
                    ->json()
                    ->columnSpanFull(),
                Textarea::make('client_snapshot')
                    ->json()
                    ->columnSpanFull(),
                TextInput::make('resolution_strategy'),
                TextInput::make('resolved_by_user_id')
                    ->numeric(),
                DateTimePicker::make('resolved_at'),
                Select::make('status')
                    ->options(ConflictStatus::class)
                    ->required(),
            ]);
    }
}
