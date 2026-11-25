<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\AmountsUtils;
use App\Contracts\GetsPlannedTransactions;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsTransactions;
use App\Contracts\GetsYearAmounts;
use App\Models\Family;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Override;

class GetYearAmount implements GetsYearAmounts
{
    use AmountsUtils;

    #[Override]
    public function getYearFiguresByFamily(Family $family, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array
    {
        $transactions_by_month = app(GetsTransactions::class)->getTransactionsByYearByFamily($family, $year);
        $scheduled_transactions_by_month = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, $year);
        $planned_transactions_by_month = app(GetsPlannedTransactions::class)->getPlannedTransactionsByYearByFamily($family, $year);

        $months = [];
        $income_by_origin = [];
        $outcome_by_origin = [];
        $cumulative = [];
        $running_net = 0.0;

        foreach (range(1, 12) as $month) {
            $month_transactions = $transactions_by_month->get($month, new Collection);
            $month_scheduled_transactions = $scheduled_transactions_by_month->get($month, new Collection);
            $month_planned_transactions = $planned_transactions_by_month->get($month, new Collection);

            $included_scheduled_transactions = $include_scheduled_transactions ? $month_scheduled_transactions : collect();
            $included_planned_transactions = $include_planned_transactions ? $month_planned_transactions : collect();

            // Entries/exits are the same partition GetsTransactions::getEntriesTransactionsByMonthByFamily()
            // / getExitsTransactionsByMonthByFamily() apply, done here in memory over the
            // already-fetched year instead of two more queries per month.
            $month_entries_transactions = $month_transactions->filter(fn (Transaction $transaction) => in_array($transaction->type, $this->positiveTransactionTypes()));
            $month_exits_transactions = $month_transactions->filter(fn (Transaction $transaction) => in_array($transaction->type, $this->negativeTransactionTypes()));

            $month_income_by_origin = $this->entriesAmountByOrigin($month_entries_transactions, $included_scheduled_transactions, $included_planned_transactions);
            $month_outcome_by_origin = $this->exitsAmountByOrigin($month_exits_transactions, $included_scheduled_transactions, $included_planned_transactions);

            $income = array_sum($month_income_by_origin);
            $outcome = array_sum($month_outcome_by_origin);
            $net = $this->netAmount($month_transactions, $included_scheduled_transactions, $included_planned_transactions);

            $months[$month] = ['income' => $income, 'outcome' => $outcome, 'net' => $net];
            $income_by_origin[$month] = $month_income_by_origin;
            $outcome_by_origin[$month] = $month_outcome_by_origin;

            $running_net += $net;
            $cumulative[$month] = $running_net;
        }

        return [
            'months' => $months,
            'cumulative' => $cumulative,
            'income_by_origin' => $income_by_origin,
            'outcome_by_origin' => $outcome_by_origin,
        ];
    }

    #[Override]
    public function getExitsAmountByAccountByMonthOfYearByFamily(Family $family, int $year): array
    {
        $accounts = $family->accounts()->get();
        $transactions_by_month = app(GetsTransactions::class)->getTransactionsByYearByFamily($family, $year);

        $result = [];
        foreach ($accounts as $account) {
            $result[$account->id] = array_fill_keys(range(1, 12), 0.0);
        }

        foreach ($transactions_by_month as $month => $month_transactions) {
            foreach ($month_transactions as $transaction) {
                if (! in_array($transaction->type, $this->negativeTransactionTypes())) {
                    continue;
                }

                if (! isset($result[$transaction->account_id])) {
                    // The account was removed since this transaction was recorded.
                    continue;
                }

                $result[$transaction->account_id][$month] += $transaction->amount;
            }
        }

        return $result;
    }
}
