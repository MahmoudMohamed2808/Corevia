<?php

namespace App\Filament\Clusters\System\Resources\AuditLogs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AuditLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('action')
                    ->required(),
                TextInput::make('module'),
                TextInput::make('subject_type'),
                TextInput::make('subject_public_id'),
                Textarea::make('old_values')
                    ->json()
                    ->columnSpanFull(),
                Textarea::make('new_values')
                    ->json()
                    ->columnSpanFull(),
                TextInput::make('ip_address'),
                Textarea::make('user_agent')
                    ->columnSpanFull(),
                DateTimePicker::make('occurred_at')
                    ->required(),
            ]);
    }
}
