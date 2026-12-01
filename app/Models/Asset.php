<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\OwnershipType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasStateMachine, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ownership' => OwnershipType::class,
            'installed_at' => 'date',
            'purchased_at' => 'date',
            'purchase_cost' => 'decimal:4',
            'warranty_starts_at' => 'date',
            'warranty_ends_at' => 'date',
            'expected_life_months' => 'int',
            'status' => AssetStatus::class,
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<CustomerSite, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'customer_site_id');
    }

    /** @return BelongsTo<AssetModel, $this> */
    public function model(): BelongsTo
    {
        return $this->belongsTo(AssetModel::class, 'asset_model_id');
    }

    /** @return BelongsTo<AssetCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    /** @return HasMany<AssetWarranty, $this> */
    public function warranties(): HasMany
    {
        return $this->hasMany(AssetWarranty::class);
    }

    /** @return HasMany<AssetInspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(AssetInspection::class);
    }

    /** @return HasMany<AssetMaintenancePlan, $this> */
    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(AssetMaintenancePlan::class);
    }

    /** @return HasMany<AssetLifecycleEvent, $this> */
    public function lifecycleEvents(): HasMany
    {
        return $this->hasMany(AssetLifecycleEvent::class);
    }

    /** @return HasMany<WorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    protected static function booted(): void
    {
        // attachable_type stores the short aliases used across the field-ops schema.
        Relation::morphMap([
            'asset' => self::class,
        ]);
    }

    /**
     * Attachments are keyed by the asset's ULID rather than its integer id.
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(
            Attachment::class,
            'attachable',
            'attachable_type',
            'attachable_public_id',
            'public_id',
        );
    }
}
