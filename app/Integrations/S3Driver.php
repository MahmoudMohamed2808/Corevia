<?php

namespace App\Integrations;

use App\Contracts\StorageDriver;
use App\Exceptions\Integration\IntegrationException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class S3Driver implements StorageDriver
{
    public function __construct(private readonly string $disk = 's3') {}

    public function put(string $path, string $contents): string
    {
        try {
            $written = Storage::disk($this->disk)->put($path, $contents, 'private');
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Failed to write to S3.',
                'storage',
                'STORAGE_PUT_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }

        if ($written !== true) {
            throw new IntegrationException(
                'S3 rejected the write.',
                'storage',
                'STORAGE_PUT_FAILED',
                ['disk' => $this->disk, 'path' => $path],
            );
        }

        return $path;
    }

    public function get(string $path): ?string
    {
        try {
            return Storage::disk($this->disk)->get($path);
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Failed to read from S3.',
                'storage',
                'STORAGE_GET_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }
    }

    public function delete(string $path): bool
    {
        try {
            return Storage::disk($this->disk)->delete($path);
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Failed to delete from S3.',
                'storage',
                'STORAGE_DELETE_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }
    }

    public function signedUrl(string $path, int $minutes = 5): string
    {
        try {
            return Storage::disk($this->disk)->temporaryUrl(
                $path,
                CarbonImmutable::now('UTC')->addMinutes(max(1, $minutes)),
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Failed to create an S3 signed URL.',
                'storage',
                'STORAGE_URL_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }
    }
}
