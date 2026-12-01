<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SyncServerEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyncServerEvent extends Model
{
    /** @use HasFactory<SyncServerEventFactory> */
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
            'sequence_number' => 'int',
            'payload' => 'array',
        ];
    }
}
