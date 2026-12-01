<?php

namespace App\Models\Concerns;

use App\Services\Organization\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;

/**
 * Assigns a company-scoped document number before a numbered document is
 * created. The allocation itself happens inside the caller's transaction via
 * DocumentNumberService so no gaps are produced by a nested transaction.
 */
trait HasSequenceNumber
{
    protected static function bootHasSequenceNumber(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->sequenceNumberColumn();

            if ($model->{$column} !== null) {
                return;
            }

            $model->{$column} = app(DocumentNumberService::class)->next($model->documentType());
        });
    }

    public function sequenceNumberColumn(): string
    {
        return 'number';
    }

    public function documentType(): string
    {
        return (string) $this->{$this->sequenceNumberColumn().'_type'};
    }
}
