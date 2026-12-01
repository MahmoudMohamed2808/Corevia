<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\TenantSubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TenantSubscription extends Model
{
    /** @use HasFactory<TenantSubscriptionFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // No SubscriptionStatus/BillingPeriod enum exists in App\Enums yet;
            // keep these as strings until one is introduced.
            'status' => 'string',
            'billing_period' => 'string',
            'contracted_unit_amount' => 'decimal:4',
            'quantity' => 'int',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsToMany<Addon, $this> */
    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(
            Addon::class,
            'tenant_subscription_addons',
            'tenant_subscription_id',
            'addon_id',
        )->withPivot(['id', 'status', 'quantity', 'contracted_unit_amount', 'starts_at', 'ends_at']);
    }
}
