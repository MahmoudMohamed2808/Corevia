<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\BookingApprovalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingApproval extends Model
{
    /** @use HasFactory<BookingApprovalFactory> */
    use BelongsToTenant, HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'decided_by_membership_id');
    }
}
