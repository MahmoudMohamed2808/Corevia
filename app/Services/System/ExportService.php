<?php

namespace App\Services\System;

use App\Contracts\StorageDriver;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\ProviderUnavailableException;
use App\Jobs\GenerateExport;
use App\Models\Attachment;
use App\Models\ExportJob;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExportService
{
    private const STATUS_QUEUED = 'QUEUED';

    private const STATUS_RUNNING = 'RUNNING';

    private const STATUS_COMPLETED = 'COMPLETED';

    private const STATUS_FAILED = 'FAILED';

    /** @var array<int, string> */
    private const FORMATS = ['csv', 'json'];

    private const RETENTION_DAYS = 7;

    public function __construct(
        protected ReportService $reports,
        protected AttachmentService $attachments,
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected ?StorageDriver $storage = null,
    ) {}

    /**
     * Record an export request and dispatch the worker after commit.
     *
     * @param  array<string, mixed>  $filters
     */
    public function queue(
        string $reportKey,
        array $filters = [],
        string $format = 'csv',
        ?int $requestedByMembershipId = null,
    ): ExportJob {
        $tenantId = $this->requireTenantId();

        if (! in_array($format, self::FORMATS, true)) {
            throw new ValidationFailedException("Unsupported export format: {$format}");
        }

        $reportKeys = array_column($this->reports->catalog(), 'key');

        if (! in_array($reportKey, $reportKeys, true)) {
            throw new ValidationFailedException("Unknown report: {$reportKey}");
        }

        $job = DB::transaction(function () use ($reportKey, $filters, $format, $requestedByMembershipId): ExportJob {
            /** @var ExportJob $job */
            $job = ExportJob::query()->create([
                'requested_by_membership_id' => $requestedByMembershipId,
                'report_key' => $reportKey,
                'format' => $format,
                'filters' => $filters,
                'status' => self::STATUS_QUEUED,
                'expires_at' => $this->clock->now()->addDays(self::RETENTION_DAYS),
                'created_at' => $this->clock->now(),
            ]);

            return $job;
        });

        DB::afterCommit(fn () => dispatch(new GenerateExport($tenantId, $job->id)));

        return $job;
    }

    /**
     * Execute a queued export: run the report, persist the file and attach it.
     */
    public function run(ExportJob $job): ExportJob
    {
        $tenantId = $this->requireTenantId();

        if ($job->tenant_id !== $tenantId) {
            throw new TenantMismatchException('Export job belongs to another company.');
        }

        if ($job->status === self::STATUS_COMPLETED) {
            return $job;
        }

        DB::transaction(function () use ($job): void {
            $job->update([
                'status' => self::STATUS_RUNNING,
                'started_at' => $this->clock->now(),
                'error_message' => null,
            ]);
        });

        try {
            $result = $this->reports->run($job->report_key, $job->filters ?? []);
            $contents = $job->format === 'json'
                ? (string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : $this->toCsv($result['columns'], $result['rows']);

            $extension = $job->format === 'json' ? 'json' : 'csv';
            $path = "tenant/{$tenantId}/exports/{$job->public_id}.{$extension}";

            $this->requireStorage()->put($path, $contents);

            DB::transaction(function () use ($job, $result, $contents): void {
                /** @var Attachment $attachment */
                $attachment = Attachment::query()->create([
                    'tenant_id' => $job->tenant_id,
                    'branch_id' => null,
                    'attachable_type' => 'export_job',
                    'attachable_public_id' => $job->public_id,
                    'original_name' => "{$job->report_key}.{$job->format}",
                    'mime_type' => $job->format === 'json' ? 'application/json' : 'text/csv',
                    'size_bytes' => strlen($contents),
                    'visibility' => 'TENANT',
                    'created_at' => $this->clock->now(),
                ]);

                $job->update([
                    'status' => self::STATUS_COMPLETED,
                    'rows_count' => count($result['rows']),
                    'file_attachment_id' => $attachment->id,
                    'completed_at' => $this->clock->now(),
                    'error_message' => null,
                ]);
            });
        } catch (Throwable $exception) {
            DB::transaction(function () use ($job, $exception): void {
                $job->update([
                    'status' => self::STATUS_FAILED,
                    'error_message' => mb_substr($exception->getMessage(), 0, 2000),
                    'completed_at' => $this->clock->now(),
                ]);
            });

            throw $exception;
        }

        return $job->refresh();
    }

    /**
     * Short-lived URL for a completed, unexpired export file.
     */
    public function download(ExportJob $job): string
    {
        $this->requireTenantId();

        if ($job->tenant_id !== $this->tenants->tenantId()) {
            throw new TenantMismatchException('Export job belongs to another company.');
        }

        $file = $job->file_attachment_id !== null
            ? Attachment::query()->find($job->file_attachment_id)
            : null;

        if ($job->status !== self::STATUS_COMPLETED || $file === null) {
            throw new ValidationFailedException('Export is not ready for download.');
        }

        if ($job->expires_at !== null && $job->expires_at->lt($this->clock->now())) {
            throw new ValidationFailedException('Export download link has expired.');
        }

        return $this->attachments->signedUrl($file, 10);
    }

    /**
     * Remove expired exports and their stored files.
     */
    public function prune(): int
    {
        $this->requireTenantId();

        $expired = ExportJob::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $this->clock->now())
            ->get();

        $storage = $this->requireStorage();

        DB::transaction(function () use ($expired, $storage): void {
            foreach ($expired as $job) {
                $file = $job->file_attachment_id !== null
                    ? Attachment::query()->find($job->file_attachment_id)
                    : null;

                if ($file !== null) {
                    $storage->delete("tenant/{$job->tenant_id}/exports/{$job->public_id}.".$job->format);
                    $file->delete();
                }

                $job->delete();
            }
        });

        return $expired->count();
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function toCsv(array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new ValidationFailedException('Unable to build the export file.');
        }

        fputcsv($handle, $columns);

        foreach ($rows as $row) {
            fputcsv($handle, array_map(
                static fn (string $column): string => (string) ($row[$column] ?? ''),
                $columns,
            ));
        }

        rewind($handle);
        $contents = (string) stream_get_contents($handle);
        fclose($handle);

        return $contents;
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to export data.');
        }

        return $tenantId;
    }

    private function requireStorage(): StorageDriver
    {
        return $this->storage ?? throw new ProviderUnavailableException('No storage driver is configured.', 'storage');
    }
}
