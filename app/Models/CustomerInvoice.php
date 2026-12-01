<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use App\Enums\InvoiceStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasSequenceNumber;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\CustomerInvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CustomerInvoice extends Model
{
    /** @use HasFactory<CustomerInvoiceFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasSequenceNumber, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'status' => InvoiceStatus::class,
            'eta_status' => EtaStatus::class,
            'exchange_rate' => 'decimal:10',
            'subtotal' => 'decimal:4',
            'discount_total' => 'decimal:4',
            'tax_total' => 'decimal:4',
            'total' => 'decimal:4',
            'base_total' => 'decimal:4',
            'paid_amount' => 'decimal:4',
            'balance' => 'decimal:4',
            'issue_date' => 'date',
            'due_date' => 'date',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
            'eta_submitted_at' => 'datetime',
            'eta_accepted_at' => 'datetime',
        ];
    }

    public function documentType(): string
    {
        return 'invoice';
    }

    public function sequenceNumberColumn(): string
    {
        return 'document_number';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<CustomerInvoiceLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(CustomerInvoiceLine::class, 'customer_invoice_id');
    }

    /** @return BelongsToMany<CustomerPayment, $this> */
    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(
            CustomerPayment::class,
            'payment_allocations',
            'customer_invoice_id',
            'customer_payment_id',
        )->withPivot(['id', 'amount']);
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'customer_invoice_id');
    }

    /** @return BelongsTo<CustomerInvoice, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_invoice_id');
    }

    /** @return HasMany<CustomerInvoice, $this> */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'parent_invoice_id')
            ->where('document_type', DocumentType::CreditNote->value);
    }

    /** @return HasMany<EtaSubmission, $this> */
    public function etaSubmissions(): HasMany
    {
        return $this->hasMany(EtaSubmission::class, 'customer_invoice_id');
    }

    /**
     * Attachments are keyed by the subject's ULID rather than its integer id.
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
