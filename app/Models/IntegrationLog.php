<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\IntegrationLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationLog extends Model
{
    /** @use HasFactory<IntegrationLogFactory> */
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
            'status' => 'string',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'http_status' => 'int',
            'duration_ms' => 'int',
        ];
    }
}
