<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\Pages;

use App\Filament\Clusters\Assets\Resources\Assets\AssetResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;
}
