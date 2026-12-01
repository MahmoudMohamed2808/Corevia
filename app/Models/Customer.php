<?php

namespace App\Models;

use App\Enums\CustomerKind;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CustomerKind::class,
            'credit_limit' => 'decimal:4',
            'payment_terms_days' => 'int',
        ];
    }

    /** @return BelongsTo<CustomerType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CustomerType::class, 'customer_type_id');
    }

    /** @return HasMany<CustomerContact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    /** @return HasMany<CustomerSite, $this> */
    public function sites(): HasMany
    {
        return $this->hasMany(CustomerSite::class);
    }

    /** @return HasMany<CustomerAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    /** @return HasMany<CustomerNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    /** @return HasMany<CustomerInteraction, $this> */
    public function interactions(): HasMany
    {
        return $this->hasMany(CustomerInteraction::class);
    }

    /** @return HasMany<CustomerAgreement, $this> */
    public function agreements(): HasMany
    {
        return $this->hasMany(CustomerAgreement::class);
    }

    /** @return HasMany<CustomerUser, $this> */
    public function portalUsers(): HasMany
    {
        return $this->hasMany(CustomerUser::class);
    }

    /** @return HasMany<Asset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /** @return HasMany<WorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /** @return HasMany<CustomerInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class);
    }

    /** @return HasMany<CustomerPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    /**
     * Net position across the customer's payments and invoices.
     */
    public function balance(): float
    {
        $paymentsTotal = (float) $this->payments()->sum('amount');
        $invoicesTotal = (float) $this->invoices()->sum('total');

        return $paymentsTotal - $invoicesTotal;
    }
}
