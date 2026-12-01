<?php

namespace App\Filament\Clusters\Team\Resources\TechnicianProfiles\Schemas;

use App\Enums\AvailabilityStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TechnicianProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'display_name')
                    ->required(),
                TextInput::make('technician_code')
                    ->required(),
                Toggle::make('can_receive_assignments')
                    ->required(),
                Select::make('availability_status')
                    ->options(AvailabilityStatus::labels())
                    ->default('AVAILABLE')
                    ->required(),
                TextInput::make('max_open_jobs')
                    ->required()
                    ->numeric()
                    ->default(5),
                TextInput::make('service_radius_km')
                    ->numeric()
                    ->default(null),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
