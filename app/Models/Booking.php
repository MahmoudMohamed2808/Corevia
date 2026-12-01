<?php

namespace App\Models;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Enums\Priority;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasSequenceNumber;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasSequenceNumber, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'booking_mode' => BookingMode::class,
            'priority' => Priority::class,
            'requested_start_at' => 'datetime',
            'requested_end_at' => 'datetime',
            'confirmed_start_at' => 'datetime',
            'confirmed_end_at' => 'datetime',
            'approved_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    /**
     * Bookings are numbered from the shared document sequence.
     */
    public function documentType(): string
    {
        return 'booking';
    }

    public function sequenceNumberColumn(): string
    {
        return 'booking_number';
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

    /** @return BelongsTo<CustomerContact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class, 'customer_contact_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<BookingSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(BookingSlot::class, 'booking_slot_id');
    }

    /** @return HasMany<BookingStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    /** @return HasMany<BookingApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(BookingApproval::class);
    }

    /** @return HasMany<BookingAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    /** @return HasOne<WorkOrder, $this> */
    public function workOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class, 'booking_id');
    }
}
