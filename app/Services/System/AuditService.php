<?php

namespace App\Services\System;

use App\Models\AuditLog;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function record(
        string $action,
        Model $subject,
        array $oldValues = [],
        array $newValues = [],
        ?Model $actor = null,
    ): AuditLog {
        $user = $actor ?? Auth::user();
        $attributes = $subject->getAttributes();
        $tenantId = $attributes['tenant_id'] ?? app(TenantManager::class)->tenantId();
        $subjectPublicId = $attributes['public_id'] ?? null;

        $membership = $user instanceof User && $tenantId !== null
            ? TenantMembership::query()
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->value('id')
            : null;

        return AuditLog::query()->create([
            'tenant_id' => $tenantId,
            'actor_user_id' => $user?->id,
            'actor_membership_id' => $membership,
            'action' => $action,
            'module' => class_basename($subject),
            'subject_type' => $subjectPublicId !== null ? $subject->getMorphClass() : null,
            'subject_id' => $subject->getKey(),
            'subject_public_id' => $subjectPublicId,
            'old_values' => $oldValues === [] ? null : $oldValues,
            'new_values' => $newValues === [] ? null : $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'occurred_at' => app(ClockService::class)->now(),
        ]);
    }

    public function forSubject(Model $subject): Builder
    {
        return AuditLog::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->orderByDesc('occurred_at');
    }

    public function prune(): int
    {
        $cutoff = app(ClockService::class)->now()->subMonths(24);

        return AuditLog::query()->where('occurred_at', '<', $cutoff)->delete();
    }
}
