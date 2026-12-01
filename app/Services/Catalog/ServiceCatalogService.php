<?php

namespace App\Services\Catalog;

use App\Enums\ServiceType;
use App\Events\ServiceBookabilityChanged;
use App\Events\ServiceCreated;
use App\Events\ServiceDuplicated;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\ChecklistTemplate;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Services\Support\ClockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceCatalogService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{code: string, name: string, service_category_id: int, service_type?: ServiceType|string, base_price?: int|float|string, duration_minutes?: int, description?: string|null, tax_rate_id?: int|null, is_bookable?: bool, is_active?: bool, requires_asset?: bool, requires_approval?: bool}  $attributes
     */
    public function create(array $attributes): Service
    {
        if (Service::query()->where('code', $attributes['code'])->exists()) {
            throw new DuplicateOperationException("Service code already in use: {$attributes['code']}");
        }

        return DB::transaction(function () use ($attributes): Service {
            /** @var Service $service */
            $service = Service::query()->create([
                'public_id' => (string) Str::ulid(),
                'service_category_id' => $attributes['service_category_id'],
                'code' => $attributes['code'],
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'service_type' => $this->normalizeType($attributes['service_type'] ?? null),
                'base_price' => $attributes['base_price'] ?? 0,
                'tax_rate_id' => $attributes['tax_rate_id'] ?? null,
                'duration_minutes' => $attributes['duration_minutes'] ?? 60,
                'requires_asset' => $attributes['requires_asset'] ?? false,
                'requires_approval' => $attributes['requires_approval'] ?? false,
                'is_bookable' => $attributes['is_bookable'] ?? false,
                'is_active' => $attributes['is_active'] ?? true,
                'sort_order' => 0,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new ServiceCreated($service)));

            return $service;
        });
    }

    /**
     * Clones the service definition and its scoped prices. Checklist templates
     * are deliberately not cloned; attach them explicitly.
     */
    public function duplicate(Service $service, ?string $code = null, ?string $name = null): Service
    {
        $newCode = $code ?? $service->code.'-COPY-'.Str::upper(Str::random(5));

        if (Service::query()->where('code', $newCode)->exists()) {
            throw new DuplicateOperationException("Service code already in use: {$newCode}");
        }

        return DB::transaction(function () use ($service, $newCode, $name): Service {
            /** @var Service $duplicate */
            $duplicate = Service::query()->create([
                'public_id' => (string) Str::ulid(),
                'service_category_id' => $service->service_category_id,
                'code' => $newCode,
                'name' => $name ?? $service->name.' (copy)',
                'description' => $service->description,
                'service_type' => $service->service_type,
                'base_price' => $service->base_price,
                'tax_rate_id' => $service->tax_rate_id,
                'duration_minutes' => $service->duration_minutes,
                'requires_asset' => $service->requires_asset,
                'requires_approval' => $service->requires_approval,
                'is_bookable' => $service->is_bookable,
                'is_active' => $service->is_active,
                'sort_order' => $service->sort_order,
                'created_at' => $this->clock->now(),
            ]);

            foreach ($service->prices as $price) {
                ServicePrice::query()->create([
                    'service_id' => $duplicate->id,
                    'branch_id' => $price->branch_id,
                    'service_area_id' => $price->service_area_id,
                    'customer_id' => $price->customer_id,
                    'price' => $price->price,
                    'min_price' => $price->min_price,
                    'effective_from' => $price->effective_from,
                    'effective_until' => $price->effective_until,
                    'is_active' => $price->is_active,
                    'created_at' => $this->clock->now(),
                ]);
            }

            DB::afterCommit(fn (): mixed => event(new ServiceDuplicated($service, $duplicate)));

            return $duplicate;
        });
    }

    public function toggleBookable(Service $service, ?bool $bookable = null): Service
    {
        $next = $bookable ?? ! $service->is_bookable;

        if ($next && ! $service->is_active) {
            throw new ValidationFailedException('An inactive service cannot be bookable.');
        }

        return DB::transaction(function () use ($service, $next): Service {
            $service->is_bookable = $next;
            $service->save();

            DB::afterCommit(fn (): mixed => event(new ServiceBookabilityChanged($service, $next)));

            return $service->refresh();
        });
    }

    /**
     * Service-specific templates take priority over generic ones.
     */
    public function resolveChecklist(Service $service): ?ChecklistTemplate
    {
        return ChecklistTemplate::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($service): void {
                $query->where('service_id', $service->id)->orWhereNull('service_id');
            })
            ->orderByRaw('service_id is null')
            ->orderBy('id')
            ->first();
    }

    private function normalizeType(ServiceType|string|null $type): ServiceType
    {
        if ($type === null) {
            return ServiceType::Repair;
        }

        if ($type instanceof ServiceType) {
            return $type;
        }

        return ServiceType::tryFrom(Str::upper($type))
            ?? throw new ValidationFailedException("Unknown service type: {$type}");
    }
}
