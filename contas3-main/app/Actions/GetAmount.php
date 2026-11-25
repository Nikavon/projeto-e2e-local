<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\AmountsUtils;
use App\Contracts\GetsAmounts;
use App\Contracts\GetsPlannedTransactions;
use App\Contracts\GetsPlannedTransactionValues;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsScheduledTransactionValues;
use App\Contracts\GetsTransactions;
use App\Enums\FlowTypes;
use App\Models\Family;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Override;

class GetAmount implements GetsAmounts
{
    use AmountsUtils;

    #[Override]
    public function getAmountOnMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float
    {
        $transactions = app(GetsTransactions::class)->getTransactionsByMonthByFamily($family, $month, $year);
        $scheduled_transactions = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, $month, $year);
        $planned_transactions = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, $month, $year);
        $included_scheduled_transactions = $include_scheduled_transactions ? $scheduled_transactions : collect();
        $included_planned_transactions = $include_planned_transactions ? $planned_transactions : collect();

        return $this->netAmount($transactions, $included_scheduled_transactions, $included_planned_transactions);
    }

    #[Override]
    public function getTotalEntriesAmount(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float
    {
        return array_sum($this->getTotalEntriesAmountByOrigin($family, $month, $year, $include_scheduled_transactions, $include_planned_transactions));
    }

    #[Override]
    public function getTotalExitsAmount(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float
    {
        return array_sum($this->getTotalExitsAmountByOrigin($family, $month, $year, $include_scheduled_transactions, $include_planned_transactions));
    }

    #[Override]
    public function getTotalEntriesAmountByOrigin(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array
    {
        $transactions = app(GetsTransactions::class)->getEntriesTransactionsByMonthByFamily($family, $month, $year);
        $scheduled_transactions = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, $month, $year);
        $planned_transactions = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, $month, $year);
        $included_scheduled_transactions = $include_scheduled_transactions ? $scheduled_transactions : collect();
        $included_planned_transactions = $include_planned_transactions ? $planned_transactions : collect();

        return $this->entriesAmountByOrigin($transactions, $included_scheduled_transactions, $included_planned_transactions);
    }

    #[Override]
    public function getTotalExitsAmountByOrigin(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array
    {
        $transactions = app(GetsTransactions::class)->getExitsTransactionsByMonthByFamily($family, $month, $year);
        $scheduled_transactions = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, $month, $year);
        $planned_transactions = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, $month, $year);
        $included_scheduled_transactions = $include_scheduled_transactions ? $scheduled_transactions : collect();
        $included_planned_transactions = $include_planned_transactions ? $planned_transactions : collect();

        return $this->exitsAmountByOrigin($transactions, $included_scheduled_transactions, $included_planned_transactions);
    }

    #[Override]
    public function getAmountByDayOfMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): Collection
    {
        $transactions = app(GetsTransactions::class)->getTransactionsByMonthByFamily($family, $month, $year);
        $scheduled_transactions = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, $month, $year);
        $planned_transactions = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, $month, $year);
        $included_scheduled_transactions = $include_scheduled_transactions ? $scheduled_transactions : collect();
        $included_planned_transactions = $include_planned_transactions ? $planned_transactions : collect();

        // Remove transactions that are related to a scheduled transaction, or to a planned
        // transaction, that is included in the totals this month.
        $transactions = $this->removeTransactionsCoveredByTotals($transactions, $included_scheduled_transactions, $included_planned_transactions);

        $days_in_month = Carbon::create($year, $month)->daysInMonth();

        // Map scheduled transactions to their calculated amounts - schedulers have a real due
        // date, so their full amount still lands on that single day.
        $scheduled_transactions_mapped = $included_scheduled_transactions->map(fn ($scheduled_transaction) => [
            'date' => $scheduled_transaction->expected_date->setMonth($month)->setYear($year)->format('Y-m-d'),
            'amount' => app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction),
        ]);

        // Spread each included planning's monthly amount evenly across every day of the month -
        // a planning has no specific due date, so its contribution accrues gradually rather than
        // landing on a single day (e.g. a 30-unit planning in a 30-day month adds 1/day). Summing
        // these back up reconstructs exactly getPlannedTransactionFinalValue()'s total by the
        // last day of the month, keeping the day chart consistent with getAmountOnMonthByFamily().
        $planned_transactions_mapped = $included_planned_transactions->flatMap(function ($planned_transaction) use ($month, $year, $days_in_month) {
            $daily_amount = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction) / $days_in_month;

            return collect(range(1, $days_in_month))->map(fn ($day) => [
                'date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
                'amount' => $daily_amount,
            ]);
        });

        // Map transactions to their dates and amounts
        $transactions_mapped = $transactions->map(fn ($transaction) => [
            'date' => $transaction->debit_date?->format('Y-m-d') ?? $transaction->payment_date?->format('Y-m-d'),
            'amount' => $transaction->amount,
        ]);

        // Merge all collections
        $merged = $transactions_mapped->push(...$scheduled_transactions_mapped, ...$planned_transactions_mapped);

        // Group by date and sum the amounts
        $unified = $merged->groupBy('date')->map(fn ($group) => [
            'date' => $group->first()['date'],
            'amount' => $group->sum('amount'),
        ])->values();

        // For each day of the month, if there is no transaction, we will add a zero amount for that day
        for ($day = 1; $day <= $days_in_month; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            if (! $unified->contains('date', $date)) {
                $unified->push([
                    'date' => $date,
                    'amount' => 0,
                ]);
            }
        }

        $unified = $unified->sortBy('date')->values();

        // For last, calculate the difference between the amount of the day and the previous day,
        // to get the cumulative amount of the month
        $current_amount = 0;
        $final = collect();
        foreach ($unified as $day) {
            $current_amount += $day['amount'];
            $final->push([
                'date' => $day['date'],
                'amount' => $current_amount,
            ]);
        }

        return $final;
    }

    #[Override]
    public function getEntriesAndExitsAmountByWeekOfMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): Collection
    {
        $entries_transactions = app(GetsTransactions::class)->getEntriesTransactionsByMonthByFamily($family, $month, $year);
        $exits_transactions = app(GetsTransactions::class)->getExitsTransactionsByMonthByFamily($family, $month, $year);
        $scheduled_transactions = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, $month, $year);
        $planned_transactions = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, $month, $year);

        $included_scheduled_transactions = $include_scheduled_transactions ? $scheduled_transactions : collect();
        $included_planned_transactions = $include_planned_transactions ? $planned_transactions : collect();

        // Remove transactions covered by an included scheduler/planning independently on each
        // side, exactly like every other GetsAmounts method - otherwise their money would be
        // dropped from the raw sum but never replaced by the scheduler/planning's own amount.
        $entries_transactions = $this->removeTransactionsCoveredByTotals($entries_transactions, $included_scheduled_transactions, $included_planned_transactions);
        $exits_transactions = $this->removeTransactionsCoveredByTotals($exits_transactions, $included_scheduled_transactions, $included_planned_transactions);

        $income_scheduled_transactions = $included_scheduled_transactions->filter(fn ($scheduled_transaction) => in_array($scheduled_transaction->type, $this->positiveTransactionTypes()));
        $outcome_scheduled_transactions = $included_scheduled_transactions->filter(fn ($scheduled_transaction) => in_array($scheduled_transaction->type, $this->negativeTransactionTypes()));
        $income_planned_transactions = $included_planned_transactions->filter(fn ($planned_transaction) => $planned_transaction->type === FlowTypes::INCOME);
        $outcome_planned_transactions = $included_planned_transactions->filter(fn ($planned_transaction) => $planned_transaction->type === FlowTypes::OUTCOME);

        $days_in_month = Carbon::create($year, $month)->daysInMonth();
        $month_start = Carbon::create($year, $month)->startOfMonth();
        $month_end = Carbon::create($year, $month)->endOfMonth()->startOfDay();

        // Calendar weeks (Monday-Sunday), clamped to the month's own bounds, so the first and
        // last buckets can be shorter than 7 days instead of bleeding into neighbouring months.
        $weeks = collect();
        $cursor = $month_start->copy();
        while ($cursor->lessThanOrEqualTo($month_end)) {
            $week_end = $cursor->copy()->endOfWeek()->startOfDay();
            if ($week_end->greaterThan($month_end)) {
                $week_end = $month_end->copy();
            }
            $weeks->push(['start' => $cursor->copy(), 'end' => $week_end]);
            $cursor = $week_end->copy()->addDay();
        }

        return $weeks->map(function (array $week) use (
            $entries_transactions, $exits_transactions,
            $income_scheduled_transactions, $outcome_scheduled_transactions,
            $income_planned_transactions, $outcome_planned_transactions,
            $month, $year, $days_in_month,
        ) {
            $start = $week['start'];
            $end = $week['end'];
            $days_in_week = $start->diffInDays($end) + 1;

            $in_week = fn ($transaction) => ($transaction->debit_date ?? $transaction->payment_date)
                ?->betweenIncluded($start, $end) ?? false;

            $income = (float) $entries_transactions->filter($in_week)->sum('amount');
            $outcome = (float) $exits_transactions->filter($in_week)->sum('amount');

            // A scheduler's whole amount lands on the week containing its (month/year-adjusted)
            // expected_date, exactly like the day-of-month breakdown.
            $scheduler_in_week = function ($scheduled_transaction) use ($month, $year, $start, $end) {
                $expected_date = $scheduled_transaction->expected_date->copy()->setMonth($month)->setYear($year);

                return $expected_date->betweenIncluded($start, $end);
            };

            $income += $income_scheduled_transactions->filter($scheduler_in_week)
                ->map(fn ($scheduled_transaction) => app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction))
                ->sum();
            $outcome += $outcome_scheduled_transactions->filter($scheduler_in_week)
                ->map(fn ($scheduled_transaction) => app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction))
                ->sum();

            // A planning's monthly amount accrues evenly per day, so a week gets its share of
            // days - summing every week back up reconstructs the same total the day-of-month
            // breakdown (and getAmountOnMonthByFamily()) would give for this planning.
            $income += $income_planned_transactions
                ->map(fn ($planned_transaction) => app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction) / $days_in_month * $days_in_week)
                ->sum();
            $outcome += $outcome_planned_transactions
                ->map(fn ($planned_transaction) => app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction) / $days_in_month * $days_in_week)
                ->sum();

            return [
                'start' => $start,
                'end' => $end,
                'income' => (float) $income,
                'outcome' => (float) $outcome,
            ];
        })->values();
    }

    #[Override]
    public function getExitsAmountByAccountByMonthByFamily(Family $family, int $month, int $year): array
    {
        $accounts = $family->accounts()->get();
        $transactions = app(GetsTransactions::class)->getTransactionsByMonthByFamily($family, $month, $year);

        $result = [];
        foreach ($accounts as $account) {
            $result[$account->id] = 0.0;
        }

        foreach ($transactions as $transaction) {
            if (! in_array($transaction->type, $this->negativeTransactionTypes())) {
                continue;
            }

            if (! isset($result[$transaction->account_id])) {
                // The account was removed since this transaction was recorded.
                continue;
            }

            $result[$transaction->account_id] += $transaction->amount;
        }

        return $result;
    }
}
