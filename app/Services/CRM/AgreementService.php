<?php

namespace App\Services\CRM;

use App\Events\CustomerAgreementActivated;
use App\Events\CustomerAgreementRenewed;
use App\Events\CustomerAgreementTerminated;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Customer;
use App\Models\CustomerAgreement;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgreementService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{title: string, starts_on: CarbonImmutable|string, ends_on?: CarbonImmutable|string|null, branch_id?: int|null, sla_response_hours?: int|null, sla_resolution_hours?: int|null, discount_percent?: int|float|string|null, payment_terms_days?: int|null, auto_renew?: bool, notes?: string|null}  $attributes
     */
    public function create(Customer $customer, array $attributes): CustomerAgreement
    {
        $startsOn = $this->toDateString($attributes['starts_on']);
        $endsOn = isset($attributes['ends_on']) && $attributes['ends_on'] !== null
            ? $this->toDateString($attributes['ends_on'])
            : null;

        if ($endsOn !== null && CarbonImmutable::parse($endsOn)->lessThan(CarbonImmutable::parse($startsOn))) {
            throw new ValidationFailedException('The agreement end date cannot precede its start date.');
        }

        return DB::transaction(function () use ($customer, $attributes, $startsOn, $endsOn): CustomerAgreement {
            /** @var CustomerAgreement $agreement */
            $agreement = CustomerAgreement::query()->create([
                'public_id' => (string) Str::ulid(),
                'customer_id' => $customer->id,
                'branch_id' => $attributes['branch_id'] ?? null,
                'agreement_number' => 'AGR-'.Str::upper(Str::random(10)),
                'title' => $attributes['title'],
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'status' => 'DRAFT',
                'sla_response_hours' => $attributes['sla_response_hours'] ?? null,
                'sla_resolution_hours' => $attributes['sla_resolution_hours'] ?? null,
                'discount_percent' => $attributes['discount_percent'] ?? 0,
                'payment_terms_days' => $attributes['payment_terms_days'] ?? null,
                'auto_renew' => $attributes['auto_renew'] ?? false,
                'notes' => $attributes['notes'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            return $agreement;
        });
    }

    public function activate(CustomerAgreement $agreement): CustomerAgreement
    {
        if ($agreement->status !== 'DRAFT') {
            throw new InvalidTransitionException("Only a draft agreement can be activated; found {$agreement->status}.");
        }

        return DB::transaction(function () use ($agreement): CustomerAgreement {
            $agreement->status = 'ACTIVE';
            $agreement->signed_at ??= $this->clock->now();
            $agreement->save();

            DB::afterCommit(fn (): mixed => event(new CustomerAgreementActivated($agreement)));

            return $agreement->refresh();
        });
    }

    public function renew(CustomerAgreement $agreement, int $months = 12): CustomerAgreement
    {
        if (! in_array($agreement->status, ['ACTIVE', 'EXPIRED'], true)) {
            throw new InvalidTransitionException("Only an active or expired agreement can be renewed; found {$agreement->status}.");
        }

        if ($months <= 0) {
            throw new ValidationFailedException('The renewal period must be at least one month.');
        }

        return DB::transaction(function () use ($agreement, $months): CustomerAgreement {
            $today = $this->clock->today();
            $endsOn = $agreement->ends_on;

            $base = $endsOn !== null && $endsOn->greaterThan($today) ? $endsOn : $today;

            $agreement->ends_on = $base->addMonths($months)->toDateString();
            $agreement->status = 'ACTIVE';
            $agreement->save();

            DB::afterCommit(fn (): mixed => event(new CustomerAgreementRenewed($agreement, $months)));

            return $agreement->refresh();
        });
    }

    public function terminate(CustomerAgreement $agreement, ?string $reason = null): CustomerAgreement
    {
        if (in_array($agreement->status, ['TERMINATED', 'CANCELLED'], true)) {
            throw new InvalidTransitionException('This agreement has already been terminated.');
        }

        return DB::transaction(function () use ($agreement, $reason): CustomerAgreement {
            $today = $this->clock->today();

            if ($agreement->ends_on === null || $agreement->ends_on->greaterThan($today)) {
                $agreement->ends_on = $today->toDateString();
            }

            if ($reason !== null && trim($reason) !== '') {
                $agreement->notes = trim($agreement->notes."\n".'Terminated: '.$reason);
            }

            $agreement->status = 'TERMINATED';
            $agreement->save();

            DB::afterCommit(fn (): mixed => event(new CustomerAgreementTerminated($agreement, $reason)));

            return $agreement->refresh();
        });
    }

    /**
     * True when an active agreement covers the customer on the given date.
     * Agreements without a branch are valid for every branch.
     */
    public function isCovered(Customer $customer, CarbonImmutable|string $date, ?int $branchId = null): bool
    {
        $day = $date instanceof CarbonImmutable ? $date : CarbonImmutable::parse($date);

        return CustomerAgreement::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'ACTIVE')
            ->where('starts_on', '<=', $day->toDateString())
            ->where(function (Builder $query) use ($day): void {
                $query->whereNull('ends_on')->orWhere('ends_on', '>=', $day->toDateString());
            })
            ->where(function (Builder $query) use ($branchId): void {
                $query->whereNull('branch_id');

                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->exists();
    }

    private function toDateString(CarbonImmutable|string $value): string
    {
        return ($value instanceof CarbonImmutable ? $value : CarbonImmutable::parse($value))->toDateString();
    }
}
