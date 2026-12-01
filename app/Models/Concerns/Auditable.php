<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use App\Services\System\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Auditable
{
    /** @var array<int, string> */
    protected static array $auditExcluded = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditService::class)->record(
                'model.created',
                $model,
                [],
                $model->auditSnapshot(),
            );
        });

        static::updated(function (Model $model): void {
            $old = [];
            $new = [];

            foreach ($model->getDirty() as $key => $value) {
                if (in_array($key, static::$auditExcluded, true)) {
                    continue;
                }

                $old[$key] = $model->getOriginal($key);
                $new[$key] = $value;
            }

            if ($new !== []) {
                app(AuditService::class)->record('model.updated', $model, $old, $new);
            }
        });

        static::deleted(function (Model $model): void {
            app(AuditService::class)->record(
                'model.deleted',
                $model,
                $model->auditSnapshot(),
                [],
            );
        });
    }

    public function audits(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'subject');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return collect($this->attributes)
            ->except(static::$auditExcluded)
            ->map(fn (mixed $value): mixed => $value instanceof \BackedEnum ? $value->value : $value)
            ->all();
    }
}
