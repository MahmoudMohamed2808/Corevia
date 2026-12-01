<?php

namespace App\Models;

use App\Enums\EtaStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\EtaSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtaSubmission extends Model
{
    /** @use HasFactory<EtaSubmissionFactory> */
    use BelongsToTenant, HasFactory;

    /** The table has created_at but no updated_at column. */
    public const UPDATED_AT = null;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EtaStatus::class,
            'request_payload' => 'array',
            'response_payload' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CustomerInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }
}
