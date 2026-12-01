<?php

namespace App\Filament\Clusters\Assets\Resources\AssetCategories\Pages;

use App\Filament\Clusters\Assets\Resources\AssetCategories\AssetCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAssetCategory extends CreateRecord
{
    protected static string $resource = AssetCategoryResource::class;
}
