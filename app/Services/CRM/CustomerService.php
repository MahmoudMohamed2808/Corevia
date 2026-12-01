<?php

namespace App\Services\CRM;

use App\Enums\CustomerKind;
use App\Events\CustomerBlocked;
use App\Events\CustomerCreated;
use App\Events\CustomerMerged;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\CustomerUser;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{name: string, kind?: CustomerKind|string, customer_type_id?: int|null, legal_name?: string|null, tax_registration_number?: string|null, phone?: string|null, email?: string|null, national_id?: string|null, credit_limit?: int|float|string|null, payment_terms_days?: int, default_branch_id?: int|null, status?: string, notes?: string|null}  $attributes
     */
    public function create(array $attributes): Customer
    {
        return DB::transaction(function () use ($attributes): Customer {
            $taxNumber = $attributes['tax_registration_number'] ?? null;

            if (is_string($taxNumber) && trim($taxNumber) !== '' && $this->taxNumberExists($taxNumber)) {
                throw new DuplicateOperationException('A customer with this tax registration number already exists.');
            }

            /** @var Customer $customer */
            $customer = Customer::query()->create([
                'public_id' => (string) Str::ulid(),
                'kind' => $this->normalizeKind($attributes['kind'] ?? null),
                'name' => $attributes['name'],
                'customer_type_id' => $attributes['customer_type_id'] ?? null,
                'legal_name' => $attributes['legal_name'] ?? null,
                'tax_registration_number' => $taxNumber,
                'phone' => $attributes['phone'] ?? null,
                'email' => $attributes['email'] ?? null,
                'national_id' => $attributes['national_id'] ?? null,
                'credit_limit' => $attributes['credit_limit'] ?? 0,
                'payment_terms_days' => $attributes['payment_terms_days'] ?? 0,
                'default_branch_id' => $attributes['default_branch_id'] ?? null,
                'status' => $attributes['status'] ?? 'ACTIVE',
                'notes' => $attributes['notes'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new CustomerCreated($customer)));

            return $customer;
        });
    }

    /**
     * @param  array{name?: string, kind?: CustomerKind|string, customer_type_id?: int|null, legal_name?: string|null, tax_registration_number?: string|null, phone?: string|null, email?: string|null, national_id?: string|null, credit_limit?: int|float|string|null, payment_terms_days?: int, default_branch_id?: int|null, status?: string, notes?: string|null}  $attributes
     */
    public function update(Customer $customer, array $attributes): Customer
    {
        return DB::transaction(function () use ($customer, $attributes): Customer {
            if (array_key_exists('tax_registration_number', $attributes)) {
                $taxNumber = $attributes['tax_registration_number'];

                if (is_string($taxNumber) && trim($taxNumber) !== '' && $this->taxNumberExists($taxNumber, $customer->id)) {
                    throw new DuplicateOperationException('A customer with this tax registration number already exists.');
                }

                $customer->tax_registration_number = $taxNumber;
            }

            $scalarFields = [
                'name', 'customer_type_id', 'legal_name', 'phone', 'email', 'national_id',
                'credit_limit', 'payment_terms_days', 'default_branch_id', 'status', 'notes',
            ];

            foreach ($scalarFields as $field) {
                if (array_key_exists($field, $attributes)) {
                    $customer->{$field} = $attributes[$field];
                }
            }

            if (array_key_exists('kind', $attributes)) {
                $customer->kind = $this->normalizeKind($attributes['kind']);
            }

            $customer->save();

            return $customer->refresh();
        });
    }

    /**
     * Finds customers sharing any of the supplied identity fields. Tenant
     * scoping comes from the BelongsToTenant global scope.
     *
     * @param  array{name?: string|null, phone?: string|null, email?: string|null, tax_registration_number?: string|null, national_id?: string|null, exclude_id?: int|null}  $criteria
     * @return Collection<int, Customer>
     */
    public function findDuplicates(array $criteria): Collection
    {
        $fields = ['name', 'phone', 'email', 'tax_registration_number', 'national_id'];

        $hasCriteria = false;

        foreach ($fields as $field) {
            if (isset($criteria[$field]) && trim((string) $criteria[$field]) !== '') {
                $hasCriteria = true;
                break;
            }
        }

        if (! $hasCriteria) {
            throw new ValidationFailedException('At least one identity field is required to find duplicates.');
        }

        return Customer::query()
            ->when(isset($criteria['exclude_id']), fn (Builder $query): Builder => $query->whereKeyNot((int) $criteria['exclude_id']))
            ->where(function (Builder $query) use ($criteria, $fields): void {
                foreach ($fields as $field) {
                    if (isset($criteria[$field]) && trim((string) $criteria[$field]) !== '') {
                        $query->orWhere($field, $criteria[$field]);
                    }
                }
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Moves every related record to the surviving customer and soft-deletes
     * the duplicate. Portal users that would violate the tenant+user unique
     * key are dropped instead of reassigned.
     */
    public function merge(Customer $primary, Customer $duplicate, bool $deleteDuplicate = true): Customer
    {
        if ($primary->tenant_id !== $duplicate->tenant_id) {
            throw new TenantMismatchException('Customers must belong to the same company to be merged.');
        }

        if ($primary->is($duplicate)) {
            throw new ValidationFailedException('A customer cannot be merged into itself.');
        }

        return DB::transaction(function () use ($primary, $duplicate, $deleteDuplicate): Customer {
            foreach ($duplicate->portalUsers as $portalUser) {
                $conflict = CustomerUser::query()
                    ->where('customer_id', $primary->id)
                    ->where('user_id', $portalUser->user_id)
                    ->exists();

                if ($conflict) {
                    $portalUser->delete();

                    continue;
                }

                $portalUser->update(['customer_id' => $primary->id]);
            }

            foreach (['contacts', 'sites', 'addresses', 'notes', 'interactions', 'agreements'] as $relation) {
                $duplicate->{$relation}()->update(['customer_id' => $primary->id]);
            }

            foreach ([Asset::query(), Booking::query(), WorkOrder::query(), CustomerInvoice::query(), CustomerPayment::query()] as $query) {
                $query->where('customer_id', $duplicate->id)->update(['customer_id' => $primary->id]);
            }

            if ($deleteDuplicate) {
                $duplicate->delete();
            }

            DB::afterCommit(fn (): mixed => event(new CustomerMerged($primary->refresh(), $duplicate)));

            return $primary->refresh();
        });
    }

    public function block(Customer $customer, ?string $reason = null): Customer
    {
        return DB::transaction(function () use ($customer, $reason): Customer {
            $customer->status = 'BLOCKED';

            if ($reason !== null && trim($reason) !== '') {
                $customer->notes = trim($customer->notes."\n".'Blocked: '.$reason);
            }

            $customer->save();

            DB::afterCommit(fn (): mixed => event(new CustomerBlocked($customer, $reason)));

            return $customer->refresh();
        });
    }

    private function taxNumberExists(string $taxNumber, ?int $exceptCustomerId = null): bool
    {
        return Customer::query()
            ->where('tax_registration_number', $taxNumber)
            ->when($exceptCustomerId !== null, fn (Builder $query): Builder => $query->whereKeyNot($exceptCustomerId))
            ->exists();
    }

    private function normalizeKind(CustomerKind|string|null $kind): CustomerKind
    {
        if ($kind === null) {
            return CustomerKind::Individual;
        }

        if ($kind instanceof CustomerKind) {
            return $kind;
        }

        return CustomerKind::tryFrom(Str::upper($kind))
            ?? throw new ValidationFailedException("Unknown customer kind: {$kind}");
    }
}
