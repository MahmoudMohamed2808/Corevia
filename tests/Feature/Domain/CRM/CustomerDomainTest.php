<?php

use App\Exceptions\Domain\DuplicateOperationException;
use App\Models\Customer;
use App\Models\CustomerAgreement;
use App\Models\Tenant;
use App\Services\CRM\AgreementService;
use App\Services\CRM\CustomerService;

it('finds identity duplicates and checks agreement coverage', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $customer = Customer::factory()->create(['tax_registration_number' => 'TAX-123', 'phone' => '1000000001']);
    $duplicate = Customer::factory()->create(['tax_registration_number' => 'TAX-123', 'phone' => '1000000002']);

    $matches = app(CustomerService::class)->findDuplicates([
        'tax_registration_number' => 'TAX-123',
        'exclude_id' => $customer->id,
    ]);

    expect($matches->pluck('id')->all())->toBe([$duplicate->id]);

    CustomerAgreement::factory()->active()->create([
        'customer_id' => $customer->id,
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);

    $agreements = app(AgreementService::class);

    expect($agreements->isCovered($customer, '2026-06-01'))->toBeTrue()
        ->and($agreements->isCovered($customer, '2027-01-01'))->toBeFalse();
});

it('rejects a customer whose tax number is already registered', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    Customer::factory()->create(['tax_registration_number' => 'TAX-999']);

    expect(fn (): Customer => app(CustomerService::class)->create([
        'name' => 'Second customer',
        'tax_registration_number' => 'TAX-999',
    ]))->toThrow(DuplicateOperationException::class);

    expect(Customer::query()->count())->toBe(1);
});
