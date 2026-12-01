<?php

namespace App\Filament\Clusters\System\Resources\Devices\Schemas;

use App\Enums\DeviceStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('device_name'),
                TextInput::make('platform'),
                TextInput::make('app_version'),
                TextInput::make('os_version'),
                TextInput::make('last_ip'),
                Select::make('status')
                    ->options(DeviceStatus::class)
                    ->required(),
            ]);
    }
}
