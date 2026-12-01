<?php

use App\Contracts\StorageDriver;
use App\Exceptions\Domain\BranchAccessDeniedException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Models\MembershipRoleAssignment;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\System\AttachmentService;
use Illuminate\Support\Str;

final class InMemoryStorageDriver implements StorageDriver
{
    /** @var array<string, string> */
    public array $files = [];

    public function put(string $path, string $contents): string
    {
        $this->files[$path] = $contents;

        return $path;
    }

    public function get(string $path): ?string
    {
        return $this->files[$path] ?? null;
    }

    public function delete(string $path): bool
    {
        unset($this->files[$path]);

        return true;
    }

    public function signedUrl(string $path, int $minutes = 5): string
    {
        return "https://files.test/{$path}?expires={$minutes}";
    }
}

beforeEach(function (): void {
    $this->app->instance(StorageDriver::class, new InMemoryStorageDriver);
});

it('stores the bytes under the active company and records the branch', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);
    $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);

    $attachment = app(AttachmentService::class)->upload([
        'attachable_type' => 'work_order',
        'attachable_public_id' => (string) Str::ulid(),
        'original_name' => 'invoice.pdf',
        'contents' => '%PDF-1.4',
        'branch_id' => $branch->id,
        'mime_type' => 'application/pdf',
        'visibility' => 'TENANT',
    ]);

    /** @var InMemoryStorageDriver $storage */
    $storage = app(StorageDriver::class);
    $path = "tenant/{$tenant->id}/attachments/{$attachment->public_id}";

    expect($attachment->tenant_id)->toBe($tenant->id)
        ->and($attachment->branch_id)->toBe($branch->id)
        ->and($storage->files)->toHaveKey($path)
        ->and($storage->files[$path])->toBe('%PDF-1.4');
});

it('refuses an attachment that belongs to another company', function (): void {
    $first = Tenant::factory()->create();
    $second = Tenant::factory()->create();

    $this->activateTenant($first);
    $attachment = app(AttachmentService::class)->upload([
        'attachable_type' => 'customer',
        'attachable_public_id' => (string) Str::ulid(),
        'original_name' => 'passport.jpg',
        'contents' => 'secret',
        'visibility' => 'TENANT',
    ]);

    $this->activateTenant($second);

    expect(fn () => app(AttachmentService::class)->assertVisible($attachment))
        ->toThrow(TenantMismatchException::class);
});

it('shows a private attachment only to its uploader', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $attachment = app(AttachmentService::class)->upload([
        'attachable_type' => 'customer',
        'attachable_public_id' => (string) Str::ulid(),
        'original_name' => 'id.png',
        'contents' => 'private',
        'visibility' => 'PRIVATE',
        'uploaded_by_user_id' => 101,
    ]);

    $service = app(AttachmentService::class);

    expect(fn () => $service->assertVisible($attachment, 101))->not->toThrow(ValidationFailedException::class)
        ->and(fn () => $service->assertVisible($attachment, 202))->toThrow(ValidationFailedException::class);
});

it('hides an attachment stored in a branch outside the active scope', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);
    $allowedBranch = Branch::factory()->create(['tenant_id' => $tenant->id]);
    $otherBranch = Branch::factory()->create(['tenant_id' => $tenant->id]);

    $attachment = app(AttachmentService::class)->upload([
        'attachable_type' => 'work_order',
        'attachable_public_id' => (string) Str::ulid(),
        'original_name' => 'signature.png',
        'contents' => 'scoped',
        'branch_id' => $otherBranch->id,
        'visibility' => 'TENANT',
    ]);

    $user = User::factory()->create();
    $membership = TenantMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);
    MembershipRoleAssignment::query()->create([
        'tenant_id' => $tenant->id,
        'tenant_membership_id' => $membership->id,
        'role_id' => Role::factory()->create(['tenant_id' => $tenant->id])->id,
        'scope_type' => 'BRANCH',
        'branch_id' => $allowedBranch->id,
        'created_at' => now(),
    ]);

    $this->forgetTenantContext();
    $this->activateTenant($tenant, $user);

    expect(fn () => app(AttachmentService::class)->assertVisible($attachment))
        ->toThrow(BranchAccessDeniedException::class);
});
