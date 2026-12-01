<?php

namespace App\Integrations;

use App\Contracts\StorageDriver;
use App\Exceptions\Integration\IntegrationException;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LocalPrivateDriver implements StorageDriver
{
    public function __construct(private readonly string $disk = 'local') {}

    public function put(string $path, string $contents): string
    {
        try {
            $written = Storage::disk($this->disk)->put($path, $contents);
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Failed to write to private storage.',
                'storage',
                'STORAGE_PUT_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }

        if ($written !== true) {
            throw new IntegrationException(
                'Private storage rejected the write.',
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
                'Failed to read from private storage.',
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
                'Failed to delete from private storage.',
                'storage',
                'STORAGE_DELETE_FAILED',
                ['disk' => $this->disk, 'path' => $path],
                $exception,
            );
        }
    }

    public function signedUrl(string $path, int $minutes = 5): string
    {
        $expires = time() + (max(1, $minutes) * 60);
        $signature = hash_hmac('sha256', $path.'|'.$expires, (string) config('app.key'));

        return Storage::disk($this->disk)->url($path).'?expires='.$expires.'&signature='.$signature;
    }
}
