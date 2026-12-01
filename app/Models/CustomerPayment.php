<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasSequenceNumber;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\CustomerPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerPayment extends Model
{
    /** @use HasFactory<CustomerPaymentFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasSequenceNumber, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'base_amount' => 'decimal:4',
            'unallocated_amount' => 'decimal:4',
            'exchange_rate' => 'decimal:10',
            'method' => 'string',
            'status' => PaymentStatus::class,
            'received_at' => 'datetime',
        ];
    }

    public function documentType(): string
    {
        return 'receipt';
    }

    public function sequenceNumberColumn(): string
    {
        return 'payment_number';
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

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'customer_payment_id');
    }

    /** @return BelongsToMany<CustomerInvoice, $this> */
    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(
            CustomerInvoice::class,
            'payment_allocations',
            'customer_payment_id',
            'customer_invoice_id',
        )->withPivot(['id', 'amount']);
    }
}
