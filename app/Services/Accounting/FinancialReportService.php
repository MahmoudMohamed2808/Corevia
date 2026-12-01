<?php

namespace App\Services\Accounting;

use App\Enums\AccountType;
use App\Models\Account;
use App\Services\Support\MoneyService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class FinancialReportService
{
    public function __construct(
        protected LedgerService $ledger,
        protected MoneyService $money,
    ) {}

    /**
     * Revenue less expenses over a period, grouped by account.
     *
     * @return array{from: string|null, to: string|null, revenue: array<int, array{account_id: int, code: string, name: string, amount: string}>, revenue_total: string, expenses: array<int, array{account_id: int, code: string, name: string, amount: string}>, expense_total: string, net_profit: string}
     */
    public function profitAndLoss(
        CarbonInterface|string|null $from = null,
        CarbonInterface|string|null $to = null,
    ): array {
        $revenue = $this->movementsFor(AccountType::Revenue, $from, $to);
        $expenses = $this->movementsFor(AccountType::Expense, $from, $to);
        $revenueTotal = array_sum(array_column($revenue, 'amountFloat'));
        $expenseTotal = array_sum(array_column($expenses, 'amountFloat'));

        return [
            'from' => $from === null ? null : CarbonImmutable::parse($from)->toDateString(),
            'to' => $to === null ? null : CarbonImmutable::parse($to)->toDateString(),
            'revenue' => $this->withoutFloat($revenue),
            'revenue_total' => $this->money->round($revenueTotal),
            'expenses' => $this->withoutFloat($expenses),
            'expense_total' => $this->money->round($expenseTotal),
            'net_profit' => $this->money->round($revenueTotal - $expenseTotal),
        ];
    }

    /**
     * Assets, liabilities and equity as of a date, with a balance check.
     *
     * @return array{as_of: string|null, assets: array<int, array{account_id: int, code: string, name: string, amount: string}>, liabilities: array<int, array{account_id: int, code: string, name: string, amount: string}>, equity: array<int, array{account_id: int, code: string, name: string, amount: string}>, assets_total: string, liabilities_total: string, equity_total: string, balanced: bool}
     */
    public function balanceSheet(CarbonInterface|string|null $asOf = null): array
    {
        $assets = $this->balancesFor(AccountType::Asset, $asOf);
        $liabilities = $this->balancesFor(AccountType::Liability, $asOf);
        $equity = $this->balancesFor(AccountType::Equity, $asOf);
        $assetsTotal = array_sum(array_column($assets, 'amountFloat'));
        $liabilitiesTotal = array_sum(array_column($liabilities, 'amountFloat'));
        $equityTotal = array_sum(array_column($equity, 'amountFloat'));

        return [
            'as_of' => $asOf === null ? null : CarbonImmutable::parse($asOf)->toDateString(),
            'assets' => $this->withoutFloat($assets),
            'liabilities' => $this->withoutFloat($liabilities),
            'equity' => $this->withoutFloat($equity),
            'assets_total' => $this->money->round($assetsTotal),
            'liabilities_total' => $this->money->round($liabilitiesTotal),
            'equity_total' => $this->money->round($equityTotal),
            'balanced' => $this->money->toBase($assetsTotal) === $this->money->toBase($liabilitiesTotal + $equityTotal),
        ];
    }

    /**
     * Cash movements on the configured cash and bank accounts.
     *
     * @return array{from: string|null, to: string|null, inflows: string, outflows: string, net: string}
     */
    public function cashFlow(
        CarbonInterface|string|null $from = null,
        CarbonInterface|string|null $to = null,
    ): array {
        $codes = array_filter([
            config('accounting.posting.payment.debit.cash'),
            config('accounting.posting.payment.debit.bank'),
        ], is_string(...));

        $inflows = 0.0;
        $outflows = 0.0;

        foreach (Account::query()->whereIn('code', $codes)->get() as $account) {
            $statement = $this->ledger->accountStatement($account, $from, $to);

            foreach ($statement['lines'] as $line) {
                $inflows += (float) $line['debit'];
                $outflows += (float) $line['credit'];
            }
        }

        return [
            'from' => $from === null ? null : CarbonImmutable::parse($from)->toDateString(),
            'to' => $to === null ? null : CarbonImmutable::parse($to)->toDateString(),
            'inflows' => $this->money->round($inflows),
            'outflows' => $this->money->round($outflows),
            'net' => $this->money->round($inflows - $outflows),
        ];
    }

    /**
     * @return array<int, array{account_id: int, code: string, name: string, amount: string, amountFloat: float}>
     */
    private function movementsFor(
        AccountType $type,
        CarbonInterface|string|null $from,
        CarbonInterface|string|null $to,
    ): array {
        $rows = [];

        foreach (Account::query()->where('account_type', $type)->orderBy('code')->get() as $account) {
            $statement = $this->ledger->accountStatement($account, $from, $to);
            $amount = (float) $statement['closing_balance'] - (float) $statement['opening_balance'];

            if ($this->money->toBase($amount) === 0) {
                continue;
            }

            $rows[] = [
                'account_id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'amount' => $this->money->round($amount),
                'amountFloat' => $amount,
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{account_id: int, code: string, name: string, amount: string, amountFloat: float}>
     */
    private function balancesFor(AccountType $type, CarbonInterface|string|null $asOf): array
    {
        $rows = [];

        foreach (Account::query()->where('account_type', $type)->orderBy('code')->get() as $account) {
            $statement = $this->ledger->accountStatement($account, null, $asOf);
            $amount = (float) $statement['closing_balance'];

            if ($this->money->toBase($amount) === 0) {
                continue;
            }

            $rows[] = [
                'account_id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'amount' => $this->money->round($amount),
                'amountFloat' => $amount,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array{account_id: int, code: string, name: string, amount: string, amountFloat: float}>  $rows
     * @return array<int, array{account_id: int, code: string, name: string, amount: string}>
     */
    private function withoutFloat(array $rows): array
    {
        return array_map(static fn (array $row): array => [
            'account_id' => $row['account_id'],
            'code' => $row['code'],
            'name' => $row['name'],
            'amount' => $row['amount'],
        ], $rows);
    }
}
