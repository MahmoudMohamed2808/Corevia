<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\ManufacturerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Manufacturer extends Model
{
    /** @use HasFactory<ManufacturerFactory> */
    use BelongsToTenant, HasFactory, HasPublicId, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<AssetModel, $this> */
    public function models(): HasMany
    {
        return $this->hasMany(AssetModel::class);
    }

    /** @return HasManyThrough<Asset, $this> */
    public function assets(): HasManyThrough
    {
        return $this->hasManyThrough(Asset::class, AssetModel::class, 'manufacturer_id', 'asset_model_id');
    }
}
