<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\ApiClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    /** @use HasFactory<ApiClientFactory> */
    use BelongsToTenant, HasFactory, HasPublicId;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'allowed_ips' => 'array',
            'rate_limit_per_minute' => 'int',
            'is_active' => 'bool',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
