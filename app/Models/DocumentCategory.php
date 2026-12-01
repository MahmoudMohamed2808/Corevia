<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DocumentCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentCategory extends Model
{
    /** @use HasFactory<DocumentCategoryFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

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
            'applies_to' => 'string',
            'is_required' => 'bool',
            'expires_after_days' => 'int',
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'document_category_id');
    }
}
