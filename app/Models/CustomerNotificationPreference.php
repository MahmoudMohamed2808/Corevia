<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\CustomerNotificationPreferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerNotificationPreference extends Model
{
    /** @use HasFactory<CustomerNotificationPreferenceFactory> */
    use BelongsToTenant, HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allow_email' => 'bool',
            'allow_sms' => 'bool',
            'allow_whatsapp' => 'bool',
            'booking_updates' => 'bool',
            'invoice_reminders' => 'bool',
            'marketing' => 'bool',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
