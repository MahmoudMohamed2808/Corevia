<?php

use App\Data\PriceResolutionData;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use App\Models\Tenant;
use App\Services\Catalog\PricingResolver;
use App\Services\Catalog\ServiceCatalogService;

it('explains why a customer-specific price wins over the branch price', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $customer = Customer::factory()->create();
    $branch = Branch::factory()->create();
    $service = Service::factory()->create();

    ServicePrice::factory()->forBranch()->create([
        'service_id' => $service->id,
        'branch_id' => $branch->id,
        'price' => 200,
        'effective_from' => '2026-01-01',
    ]);

    ServicePrice::factory()->forCustomer()->create([
        'service_id' => $service->id,
        'customer_id' => $customer->id,
        'price' => 150,
        'effective_from' => '2026-01-01',
    ]);

    $resolver = app(PricingResolver::class);
    $resolution = $resolver->resolve($service, $customer, $branch, '2026-06-01');

    expect($resolution)->toBeInstanceOf(PriceResolutionData::class)
        ->and((float) $resolution->amount)->toBe(150.0)
        ->and($resolution->source)->toBe('customer')
        ->and($resolution->matched)->toBeTrue()
        ->and($resolver->explain($service, $customer, $branch, '2026-06-01')->reason)->toContain('Customer-specific');
});

it('refuses to create two services with the same code', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $category = ServiceCategory::factory()->create();

    app(ServiceCatalogService::class)->create([
        'code' => 'SRV-DUPLICATE',
        'name' => 'First service',
        'service_category_id' => $category->id,
    ]);

    expect(fn (): Service => app(ServiceCatalogService::class)->create([
        'code' => 'SRV-DUPLICATE',
        'name' => 'Second service',
        'service_category_id' => $category->id,
    ]))->toThrow(DuplicateOperationException::class);

    expect(Service::query()->where('code', 'SRV-DUPLICATE')->count())->toBe(1);
});
