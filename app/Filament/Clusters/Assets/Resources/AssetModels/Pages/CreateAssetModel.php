<?php

namespace App\Filament\Clusters\Assets\Resources\AssetModels\Pages;

use App\Filament\Clusters\Assets\Resources\AssetModels\AssetModelResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAssetModel extends CreateRecord
{
    protected static string $resource = AssetModelResource::class;
}
