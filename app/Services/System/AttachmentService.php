<?php

namespace App\Services\System;

use App\Contracts\StorageDriver;
use App\Exceptions\Domain\BranchAccessDeniedException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\ProviderUnavailableException;
use App\Models\Attachment;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttachmentService
{
    private const VISIBILITY_PRIVATE = 'PRIVATE';

    private const VISIBILITY_TENANT = 'TENANT';

    private const VISIBILITY_PUBLIC = 'PUBLIC';

    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected ?StorageDriver $storage = null,
    ) {}

    /**
     * Store the bytes and record their metadata under the active company.
     *
     * @param  array{
     *     attachable_type: string,
     *     attachable_public_id: string,
     *     original_name: string,
     *     contents: string,
     *     branch_id?: int|null,
     *     mime_type?: string|null,
     *     document_category_id?: int|null,
     *     visibility?: string,
     *     expires_at?: string|null,
     *     notes?: string|null,
     *     uploaded_by_user_id?: int|null,
     *     uploaded_by_membership_id?: int|null
     * }  $attributes
     */
    public function upload(array $attributes): Attachment
    {
        $tenantId = $this->requireTenantId();
        $visibility = $attributes['visibility'] ?? self::VISIBILITY_PRIVATE;

        $this->assertVisibility($visibility);
        $this->assertBranch($attributes['branch_id'] ?? null);

        $publicId = (string) Str::ulid();
        $path = $this->pathFor($tenantId, $publicId);
        $contents = $attributes['contents'];

        $storage = $this->requireStorage();
        $storage->put($path, $contents);

        return DB::transaction(function () use ($attributes, $tenantId, $publicId, $visibility, $contents): Attachment {
            /** @var Attachment $attachment */
            $attachment = Attachment::query()->create([
                'public_id' => $publicId,
                'tenant_id' => $tenantId,
                'branch_id' => $attributes['branch_id'] ?? null,
                'attachable_type' => $attributes['attachable_type'],
                'attachable_public_id' => $attributes['attachable_public_id'],
                'document_category_id' => $attributes['document_category_id'] ?? null,
                'original_name' => $attributes['original_name'],
                'mime_type' => $attributes['mime_type'] ?? null,
                'size_bytes' => strlen($contents),
                'visibility' => $visibility,
                'uploaded_by_user_id' => $attributes['uploaded_by_user_id'] ?? null,
                'uploaded_by_membership_id' => $attributes['uploaded_by_membership_id'] ?? null,
                'expires_at' => $attributes['expires_at'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            return $attachment;
        });
    }

    /**
     * Soft-delete the metadata and remove the bytes from the storage driver.
     */
    public function delete(Attachment $attachment, ?int $userId = null, ?int $membershipId = null): void
    {
        $this->assertVisible($attachment, $userId, $membershipId);
        $this->requireStorage()->delete($this->pathFor($attachment->tenant_id, $attachment->public_id));

        DB::transaction(fn () => $attachment->delete());
    }

    /**
     * Issue a short-lived URL after the visibility checks pass.
     */
    public function signedUrl(
        Attachment $attachment,
        int $minutes = 5,
        ?int $userId = null,
        ?int $membershipId = null,
    ): string {
        $this->assertVisible($attachment, $userId, $membershipId);

        if ($minutes < 1) {
            throw new ValidationFailedException('A signed URL lifetime must be at least one minute.');
        }

        return $this->requireStorage()->signedUrl(
            $this->pathFor($attachment->tenant_id, $attachment->public_id),
            $minutes,
        );
    }

    /**
     * Enforce tenant, branch and visibility boundaries on an attachment.
     * The actor is passed explicitly: services never read the request/session.
     */
    public function assertVisible(Attachment $attachment, ?int $userId = null, ?int $membershipId = null): void
    {
        $tenantId = $this->requireTenantId();

        if ($attachment->tenant_id !== $tenantId) {
            throw new TenantMismatchException('Attachment belongs to another company.');
        }

        if ($attachment->expires_at !== null && $attachment->expires_at->lt($this->clock->today())) {
            throw new ValidationFailedException('Attachment has expired.');
        }

        if ($attachment->branch_id !== null) {
            $this->assertBranch($attachment->branch_id);
        }

        switch ($attachment->visibility) {
            case self::VISIBILITY_PRIVATE:
                $isUploader = ($userId !== null && $attachment->uploaded_by_user_id === $userId)
                    || ($membershipId !== null && $attachment->uploaded_by_membership_id === $membershipId);

                if (! $isUploader) {
                    throw new ValidationFailedException('Attachment is not visible to this identity.');
                }

                break;
            case self::VISIBILITY_TENANT:
            case self::VISIBILITY_PUBLIC:
                break;
            default:
                throw new ValidationFailedException('Attachment has an unsupported visibility value.');
        }
    }

    private function pathFor(int $tenantId, string $publicId): string
    {
        return "tenant/{$tenantId}/attachments/{$publicId}";
    }

    private function assertVisibility(string $visibility): void
    {
        if (! in_array($visibility, [self::VISIBILITY_PRIVATE, self::VISIBILITY_TENANT, self::VISIBILITY_PUBLIC], true)) {
            throw new ValidationFailedException("Unsupported attachment visibility: {$visibility}");
        }
    }

    private function assertBranch(?int $branchId): void
    {
        if ($branchId === null) {
            return;
        }

        if (! $this->tenants->canAccessBranch($branchId)) {
            throw new BranchAccessDeniedException('Attachment branch is outside the active scope.');
        }
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to manage attachments.');
        }

        return $tenantId;
    }

    private function requireStorage(): StorageDriver
    {
        return $this->storage ?? throw new ProviderUnavailableException('No storage driver is configured.', 'storage');
    }
}
