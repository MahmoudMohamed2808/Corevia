<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TaxRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxRate extends Model
{
    /** @use HasFactory<TaxRateFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:6',
            'is_inclusive' => 'bool',
            'is_default' => 'bool',
            'is_active' => 'bool',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    /** @return HasMany<Service, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'tax_rate_id');
    }

    /** @return HasMany<CustomerInvoiceLine, $this> */
    public function invoiceLines(): HasMany
    {
        return $this->hasMany(CustomerInvoiceLine::class, 'tax_rate_id');
    }
}
