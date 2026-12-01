<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\Support\TenantManager;

it('stamps new tenant-owned records with the active company', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $branch = Branch::factory()->create(['code' => 'MAIN']);

    expect($branch->tenant_id)->toBe($tenant->id);
});

it('hides records belonging to another company', function (): void {
    $first = Tenant::factory()->create();
    $second = Tenant::factory()->create();

    $this->activateTenant($first);
    $firstBranch = Branch::factory()->create(['code' => 'FIRST']);

    $this->activateTenant($second);
    $secondBranch = Branch::factory()->create(['code' => 'SECOND']);

    expect(Branch::query()->pluck('id')->all())->toBe([$secondBranch->id])
        ->and(Branch::query()->find($firstBranch->id))->toBeNull();
});

it('restores the previous company after runFor', function (): void {
    $first = Tenant::factory()->create();
    $second = Tenant::factory()->create();

    $manager = app(TenantManager::class);
    $this->activateTenant($first);

    $result = $manager->runFor($second, fn (): int => $manager->tenantId());

    expect($result)->toBe($second->id)
        ->and($manager->tenantId())->toBe($first->id);
});

it('writes an audit entry for an auditable model', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $branch = Branch::factory()->create(['code' => 'AUDITED']);

    expect($branch->audits()->count())->toBe(1);
});
