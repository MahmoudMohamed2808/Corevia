<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\CustomerAgreementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerAgreement extends Model
{
    /** @use HasFactory<CustomerAgreementFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasStateMachine, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'signed_at' => 'datetime',
            'sla_response_hours' => 'int',
            'sla_resolution_hours' => 'int',
            'discount_percent' => 'decimal:6',
            'payment_terms_days' => 'int',
            'auto_renew' => 'bool',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<WorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'customer_agreement_id');
    }

    /** @return HasMany<CustomerInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'customer_agreement_id');
    }
}
