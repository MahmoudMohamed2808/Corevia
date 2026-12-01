<?php

namespace App\Services\Organization;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BranchService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{name: string, country_id: int, code?: string, phone?: string|null, email?: string|null, city?: string|null, address?: string|null, is_main?: bool}  $attributes
     */
    public function create(array $attributes): Branch
    {
        return DB::transaction(function () use ($attributes): Branch {
            $code = $attributes['code'] ?? Str::upper(Str::slug($attributes['name']));

            if (Branch::query()->where('code_active', $code)->exists()) {
                throw new ValidationFailedException("Branch code already in use: {$code}");
            }

            /** @var Branch $branch */
            $branch = Branch::query()->create([
                'public_id' => (string) Str::ulid(),
                'name' => $attributes['name'],
                'code' => $code,
                'country_id' => $attributes['country_id'],
                'phone' => $attributes['phone'] ?? null,
                'email' => $attributes['email'] ?? null,
                'city' => $attributes['city'] ?? null,
                'address' => $attributes['address'] ?? null,
                'is_main' => $attributes['is_main'] ?? false,
                'is_active' => true,
                'created_at' => $this->clock->now(),
            ]);

            return $branch;
        });
    }

    public function setMain(Branch $branch): void
    {
        DB::transaction(function () use ($branch): void {
            Branch::query()->where('tenant_id', $branch->tenant_id)->update(['is_main' => false]);
            $branch->update(['is_main' => true]);
        });
    }

    public function deactivate(Branch $branch): void
    {
        if ($branch->is_main) {
            throw new ValidationFailedException('The main branch cannot be deactivated.');
        }

        $branch->update(['is_active' => false]);
    }

    public function syncMembers(Branch $branch): void
    {
        // membership_branches is the source of truth; synchronisation from
        // employee_branch_assignments is intentionally not performed.
        app(TenantManager::class)->assertBranchAccess($branch->id);
    }
}
