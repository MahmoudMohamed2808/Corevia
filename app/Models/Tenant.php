<?php

namespace App\Models;

use App\Enums\TenantStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, HasPublicId, HasStateMachine, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'trial_ends_at' => 'datetime',
            'activated_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    /** @return HasOne<TenantSetting> */
    public function settings(): HasOne
    {
        return $this->hasOne(TenantSetting::class);
    }

    /** @return HasMany<TenantMembership> */
    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    /** @return HasMany<Branch> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /** @return HasMany<TenantSubscription> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function activeSubscription(): ?TenantSubscription
    {
        return $this->subscriptions()
            ->where('status', 'ACTIVE')
            ->latest('starts_at')
            ->first();
    }

    /** @return HasMany<TenantUsageMetric> */
    public function usageMetrics(): HasMany
    {
        return $this->hasMany(TenantUsageMetric::class);
    }

    /**
     * The plan of the currently active subscription, reached through the
     * tenant's subscriptions rather than a direct column on the tenant.
     *
     * @return HasOneThrough<Plan, TenantSubscription>
     */
    public function plan(): HasOneThrough
    {
        return $this->hasOneThrough(
            Plan::class,
            TenantSubscription::class,
            'tenant_id',
            'id',
            'id',
            'plan_id',
        )
            ->where('tenant_subscriptions.status', 'ACTIVE')
            ->latest('tenant_subscriptions.starts_at');
    }
}
