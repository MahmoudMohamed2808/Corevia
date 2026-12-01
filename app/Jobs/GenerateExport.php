<?php

namespace App\Jobs;

use App\Models\ExportJob;
use App\Models\Tenant;
use App\Services\Support\TenantManager;
use App\Services\System\ExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateExport implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public int $timeout = 300;

    public function __construct(
        public int $tenantId,
        public int $exportJobId,
    ) {}

    public function uniqueId(): string
    {
        return "export:{$this->exportJobId}";
    }

    public function handle(ExportService $exports, TenantManager $tenants): void
    {
        $tenant = Tenant::find($this->tenantId);

        if ($tenant === null) {
            return;
        }

        $tenants->runFor($tenant, function () use ($exports): void {
            $job = ExportJob::query()->findOrFail($this->exportJobId);
            $exports->run($job);
        });
    }
}
