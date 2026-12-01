<?php

namespace App\Models;

use Database\Factories\CurrencyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    /** @use HasFactory<CurrencyFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decimal_places' => 'int',
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<TenantSetting> */
    public function tenantSettings(): HasMany
    {
        return $this->hasMany(TenantSetting::class, 'default_currency_id');
    }

    /** @return HasMany<CustomerInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'currency_id');
    }
}
