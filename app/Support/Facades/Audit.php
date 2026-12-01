<?php

namespace App\Support\Facades;

use App\Services\System\AuditService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\AuditLog record(string $action, \Illuminate\Database\Eloquent\Model $subject, array $oldValues = [], array $newValues = [], ?\Illuminate\Database\Eloquent\Model $actor = null)
 * @method static \Illuminate\Database\Eloquent\Builder forSubject(\Illuminate\Database\Eloquent\Model $subject)
 *
 * @see AuditService
 */
class Audit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AuditService::class;
    }
}
