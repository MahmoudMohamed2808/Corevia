<?php

namespace App\Models;

use Database\Factories\AddonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Addon extends Model
{
    /** @use HasFactory<AddonFactory> */
    use HasFactory, SoftDeletes;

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

    /** @return HasMany<AddonPrice> */
    public function prices(): HasMany
    {
        return $this->hasMany(AddonPrice::class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /** @return BelongsToMany<TenantSubscription, $this> */
    public function subscriptions(): BelongsToMany
    {
        return $this->belongsToMany(
            TenantSubscription::class,
            'tenant_subscription_addons',
            'addon_id',
            'tenant_subscription_id',
        )->withPivot(['id', 'status', 'quantity', 'contracted_unit_amount', 'starts_at', 'ends_at']);
    }
}
