<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\PlannedTransactionValidationRules;
use App\Concerns\ScheduledTransactionsUtils;
use App\Concerns\TransactionsUtils;
use App\Contracts\AdjustsPlannedTransactionValueWithTransactions;
use App\Contracts\CreatesNewPlannedTransactions;
use App\Contracts\DeletesPlannedTransactions;
use App\Contracts\EditsPlannedTransactions;
use App\Contracts\GetsPlannedTransactions;
use App\Contracts\GetsPlannedTransactionValues;
use App\Contracts\GetsPlannedTransactionYearSummaries;
use App\Contracts\VinculateTransactionsToPlannedTransactions;
use App\Enums\FlowTypes;
use App\Models\Family;
use App\Models\PlannedTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use LogicException;
use Override;

class ManagePlannedTransaction implements AdjustsPlannedTransactionValueWithTransactions, CreatesNewPlannedTransactions, DeletesPlannedTransactions, EditsPlannedTransactions, GetsPlannedTransactions, GetsPlannedTransactionValues, GetsPlannedTransactionYearSummaries, VinculateTransactionsToPlannedTransactions
{
    use PlannedTransactionValidationRules, ScheduledTransactionsUtils, TransactionsUtils;

    #[Override]
    public function createPlannedTransaction(array $input): PlannedTransaction
    {
        Validator::make($input, $this->plannedTransactionRules())->validate();

        return PlannedTransaction::create([
            'family_id' => $input['family_id'],
            'signature' => $input['signature'],
            'description' => $input['description'],
            'start_date' => $this->prepateStartDate($input['start_date']),
            'end_date' => $this->prepareEndDate($input['end_date']),
            'expected_amount' => $this->convertAmountBasedOnFlowType($input['expected_amount'], $input['type']),
            'type' => $this->prepareFlowType($input['type']),
        ]);
    }

    #[Override]
    public function deleteAllTimePlannedTransaction(string $signature): void
    {
        $planned_transactions = $this->getPlannedTransactionsBySignature($signature);

        foreach ($planned_transactions as $planned_transaction) {
            $planned_transaction->delete();
        }
    }

    #[Override]
    public function deletePlannedTransactionForMonthAndYear(string $signature, int $month, int $year): void
    {
        // Check if the relevant planned transaction exists for the specified month and year. If
        // not, we can throw an exception.
        $relevant_planned_transaction = $this->findPlannedTransaction($signature, $month, $year);

        if (! $relevant_planned_transaction) {
            throw new Exception('Planned transaction not found for the specified month and year.');
        }

        // Split the planned transaction for the specified month and year, if necessary, to
        // isolate the planned transaction for the month and year, and then delete it.
        $planned_transactions = $this->isolatePlannedTransactionForMonthAndYear($signature, $month, $year);
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($planned_transactions as $planned_transaction) {
            if ($planned_transaction->start_date->equalTo($start_date) && $planned_transaction->end_date?->equalTo($end_date)) {
                $planned_transaction->delete();

                return;
            }
        }
    }

    #[Override]
    public function deletePlannedTransactionForAllFutureMonthsAndYears(string $signature, int $month, int $year): void
    {
        // Check if the relevant planned transaction exists for the specified month and year. If
        // not, we can throw an exception.
        $relevant_planned_transaction = $this->findPlannedTransaction($signature, $month, $year);

        if (! $relevant_planned_transaction) {
            throw new Exception('Planned transaction not found for the specified month and year.');
        }

        // Truncate the end date to the last day of the previous month. But, if that would fall
        // before the planned transaction's own start date, it no longer covers any month at all,
        // so delete it instead of leaving a dangling row with end_date < start_date.
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $new_end_date = $start_date->copy()->subDay();
        if ($new_end_date->lessThan($relevant_planned_transaction->start_date)) {
            $relevant_planned_transaction->delete();
        } else {
            $relevant_planned_transaction->update(['end_date' => $new_end_date->format('Y-m-d')]);
        }

        $future_planned_transactions = $this->getFuturePlannedTransactions($signature, $month, $year);
        foreach ($future_planned_transactions as $planned_transaction) {
            $planned_transaction->delete();
        }
    }

    #[Override]
    public function editAllTimePlannedTransaction(string $signature, array $input): void
    {
        Validator::make($input, [
            ...$this->plannedTransactionRules(),
            'signature' => ['nullable'], // ignore the signature for validation
        ])->validate();

        $planned_transactions = $this->getPlannedTransactionsBySignature($signature);

        foreach ($planned_transactions as $planned_transaction) {
            $planned_transaction->update([
                'signature' => $signature,
                'description' => $input['description'],
                'start_date' => $input['start_date'],
                'end_date' => $input['end_date'] ?? null,
                'expected_amount' => $this->convertAmountBasedOnFlowType($input['expected_amount'], $input['type']),
                'type' => $this->prepareFlowType($input['type']),
            ]);
        }
    }

    #[Override]
    public function editPlannedTransactionForMonthAndYear(string $signature, array $input, int $month, int $year): PlannedTransaction
    {
        Validator::make($input, [
            ...$this->plannedTransactionRules(),
            'signature' => ['nullable'], // ignore the signature
        ])->validate();

        $planned_transaction = $this->findPlannedTransaction($signature, $month, $year);

        if (! $planned_transaction) {
            throw new Exception('Planned transaction not found for the specified month and year.');
        }

        // Split the planned transaction for the specified month and year, if necessary, to
        // isolate the planned transaction for the month and year, and then update it with the
        // new details.
        $planned_transactions = $this->isolatePlannedTransactionForMonthAndYear($signature, $month, $year);

        // Edit the planned transaction for the specified month and year with the new details.
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($planned_transactions as $planned_transaction) {
            if ($planned_transaction->start_date->equalTo($start_date) && $planned_transaction->end_date?->equalTo($end_date)) {
                $planned_transaction->update([
                    'description' => $input['description'],
                    'expected_amount' => $this->convertAmountBasedOnFlowType($input['expected_amount'], $input['type']),
                    'type' => $this->prepareFlowType($input['type']),
                ]);

                return $planned_transaction;
            }
        }

        throw new LogicException('Planned transaction not found for the specified month and year after isolation.');
    }

    #[Override]
    public function editPlannedTransactionForAllFutureMonthsAndYears(string $signature, array $input, int $month, int $year): PlannedTransaction
    {
        Validator::make($input, [
            ...$this->plannedTransactionRules(),
            'signature' => ['nullable'], // ignore the signature
        ])->validate();

        $planned_transaction = $this->findPlannedTransaction($signature, $month, $year);

        if (! $planned_transaction) {
            throw new Exception('Planned transaction not found for the specified month and year.');
        }

        // Update the planned transaction for the specified month and year with the new details.
        $planned_transaction->update([
            'description' => $input['description'],
            'expected_amount' => $this->convertAmountBasedOnFlowType($input['expected_amount'], $input['type']),
            'type' => $this->prepareFlowType($input['type']),
        ]);

        // If exists any future planned transaction with the same signature, update it with the
        // new details as well.
        $future_planned_transactions = $this->getFuturePlannedTransactions($signature, $month, $year);
        foreach ($future_planned_transactions as $future_planned_transaction) {
            $future_planned_transaction->update([
                'description' => $input['description'],
                'expected_amount' => $this->convertAmountBasedOnFlowType($input['expected_amount'], $input['type']),
                'type' => $this->prepareFlowType($input['type']),
            ]);
        }

        return $planned_transaction;
    }

    #[Override]
    public function getPlannedTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return $family->planned_transactions()
            ->with('transactions')
            ->where('start_date', '<=', $start_date->format('Y-m-d'))
            ->where(function (Builder $query) use ($end_date) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $end_date->format('Y-m-d'));
            })
            ->get();
    }

    #[Override]
    public function getPlannedTransactionsByYearByFamily(Family $family, int $year): Collection
    {
        $year_start = $this->calculateStartDateOfMonthAndYear(1, $year);
        $year_end = $this->calculateEndDateOfMonthAndYear(12, $year);

        // Coarse SQL prefilter: every row that overlaps the year at all.
        $rows = $family->planned_transactions()
            ->with('transactions')
            ->where('start_date', '<=', $year_end->format('Y-m-d'))
            ->where(function (Builder $query) use ($year_start) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $year_start->format('Y-m-d'));
            })
            ->get();

        // Exact per-month predicate, identical to getPlannedTransactionsByMonthByFamily(): a row
        // is the occurrence for month M only if it fully covers month M, not merely overlaps it.
        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($rows, $year) {
            $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
            $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

            return [$month => $rows->filter(fn (PlannedTransaction $row) => $row->start_date->lessThanOrEqualTo($start_date)
                && ($row->end_date === null || $row->end_date->greaterThanOrEqualTo($end_date)))->values()];
        });
    }

    #[Override]
    public function findPlannedTransaction(string $signature, int $month, int $year): ?PlannedTransaction
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return PlannedTransaction::where('signature', $signature)
            ->where('start_date', '<=', $start_date->format('Y-m-d'))
            ->where(function (Builder $query) use ($end_date) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $end_date->format('Y-m-d'));
            })
            ->first();
    }

    #[Override]
    public function getPlannedTransactionBalance(PlannedTransaction $planned_transaction): float
    {
        $paid_amount = $planned_transaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance)
            ->sum('amount');

        return $planned_transaction->expected_amount - $paid_amount;
    }

    #[Override]
    public function getPlannedTransactionFinalValue(PlannedTransaction $planned_transaction): float
    {
        $linked_transactions = $planned_transaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance);

        $sum_of_transactions = $linked_transactions->sum('amount');

        // A linked transaction running against the planning's own direction raises what it still
        // has to cover, so it moves expected_amount further from zero instead of being treated
        // as a (partial) fulfillment towards it.
        $planning_is_income = $planned_transaction->type === FlowTypes::INCOME;
        $opposite_direction_sum = $linked_transactions
            ->filter(fn (Transaction $transaction) => $planning_is_income
                ? in_array($transaction->type, $this->negativeTransactionTypes())
                : in_array($transaction->type, $this->positiveTransactionTypes()))
            ->sum('amount');
        $expectation = $planned_transaction->expected_amount - $opposite_direction_sum;

        if ($planning_is_income) {
            return max($sum_of_transactions, $expectation);
        }

        return min($sum_of_transactions, $expectation);
    }

    #[Override]
    public function getPlannedTransactionActualValue(PlannedTransaction $planned_transaction): float
    {
        $paid_amount = $planned_transaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance)
            ->sum('amount');

        return (float) $paid_amount;
    }

    #[Override]
    public function getPlannedTransactionYearSummariesByFamily(Family $family, int $year): Collection
    {
        $rows_by_month = $this->getPlannedTransactionsByYearByFamily($family, $year);

        // Group every row of the year by signature - the same row appears under every month it
        // covers, and one logical planning can be several different rows across the year.
        $entries_by_signature = collect();
        foreach ($rows_by_month as $month => $rows) {
            foreach ($rows as $row) {
                $entries_by_signature->put(
                    $row->signature,
                    $entries_by_signature->get($row->signature, collect())->push(['month' => $month, 'row' => $row]),
                );
            }
        }

        return $entries_by_signature->map(function (Collection $entries, string $signature) {
            $months = array_fill_keys(range(1, 12), null);
            $total_planned = 0.0;
            $total_actual = 0.0;

            foreach ($entries as $entry) {
                $month = $entry['month'];
                $row = $entry['row'];

                $actual = app(GetsPlannedTransactionValues::class)->getPlannedTransactionActualValue($row);

                $months[$month] = [
                    'planned_transaction' => $row,
                    'planned' => $row->expected_amount,
                    'actual' => $actual,
                ];

                $total_planned += $row->expected_amount;
                $total_actual += $actual;
            }

            // description, type and expected_amount are taken from the row covering the latest
            // month of the year, since editing one month can leave them differing per row.
            $latest_row = $entries->sortByDesc('month')->first()['row'];

            return [
                'signature' => $signature,
                'description' => $latest_row->description,
                'type' => $latest_row->type,
                'expected_amount' => $latest_row->expected_amount,
                'months' => $months,
                'total_planned' => $total_planned,
                'total_actual' => $total_actual,
            ];
        })->values();
    }

    #[Override]
    public function attachTransactionToPlannedTransaction(Transaction $transaction, PlannedTransaction $planned_transaction, int $month, int $year, bool $sum_to_balance = true): void
    {
        $planned_transaction = $this->findIsolatedPlannedTransactionForMonthAndYear($planned_transaction->signature, $month, $year);

        $planned_transaction->transactions()->syncWithoutDetaching([
            $transaction->id => ['sum_to_balance' => $sum_to_balance],
        ]);
    }

    #[Override]
    public function detachTransactionFromPlannedTransaction(Transaction $transaction, PlannedTransaction $planned_transaction): void
    {
        $planned_transaction->transactions()->detach($transaction->id);
    }

    #[Override]
    public function adjustPlannedTransactionValueWithTransaction(Transaction $transaction, PlannedTransaction $planned_transaction, int $month, int $year, bool $sum_to_balance = true): PlannedTransaction
    {
        // Isolate the planned transaction for the specified month and year, if necessary, so only
        // that month is affected by the adjustment.
        $planned_transaction = $this->findIsolatedPlannedTransactionForMonthAndYear($planned_transaction->signature, $month, $year);

        $planned_transaction->transactions()->syncWithoutDetaching([
            $transaction->id => ['sum_to_balance' => $sum_to_balance],
        ]);

        return $planned_transaction;
    }

    /**
     * Normalize a flow type input (either a FlowTypes instance or its raw string value) to its
     * underlying string value.
     */
    private function prepareFlowType(mixed $type): string
    {
        if (is_string($type)) {
            return $type;
        }

        if ($type instanceof FlowTypes) {
            return $type->value;
        }

        throw new Exception('Invalid flow type');
    }

    /**
     * Force the sign of an expected amount to match its flow type: positive for an income,
     * negative for an outcome.
     */
    private function convertAmountBasedOnFlowType(float $amount, mixed $type): float
    {
        return FlowTypes::from($this->prepareFlowType($type)) === FlowTypes::INCOME
            ? abs($amount)
            : -abs($amount);
    }

    /**
     * Calculate the start date of a month of the year.
     */
    private function calculateStartDateOfMonthAndYear(int $month, int $year): Carbon
    {
        return Carbon::create($year, $month)->startOfMonth();
    }

    /**
     * Calculate the end date of a month of the year.
     */
    private function calculateEndDateOfMonthAndYear(int $month, int $year): Carbon
    {
        return Carbon::create($year, $month)->endOfMonth()->startOfDay();
    }

    /**
     * Isolate a planned transaction on the specified month and year, if necessary, and return
     * the resulting planned transaction that covers exactly that month and year.
     */
    private function findIsolatedPlannedTransactionForMonthAndYear(string $signature, int $month, int $year): PlannedTransaction
    {
        $planned_transactions = $this->isolatePlannedTransactionForMonthAndYear($signature, $month, $year);

        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($planned_transactions as $planned_transaction) {
            if ($planned_transaction->start_date->equalTo($start_date) && $planned_transaction->end_date?->equalTo($end_date)) {
                return $planned_transaction;
            }
        }

        throw new LogicException('Planned transaction not found for the specified month and year after isolation.');
    }

    /**
     * Isolate a planned transaction on specific month on the year. It will return up to three
     * planned transactions, one for the past, one for the specific month on the year and one
     * for the future. In some cases, we don't need the future planned transaction. So, to avoid
     * the creation of a future planned transaction that will never be used, set the param
     * $avoid_future to true.
     *
     * @return Collection<PlannedTransaction>
     */
    private function isolatePlannedTransactionForMonthAndYear(string $signature, int $month, int $year, bool $avoid_future = false): Collection
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        $relevant_planned_transaction = $this->findPlannedTransaction($signature, $month, $year);

        // If the relevant planned transaction doesn't exist, we can throw an exception.
        if (! $relevant_planned_transaction) {
            throw new Exception('Planned transaction not found for the specified month and year.');
        }

        // If the start date and end date are both within the specified month and year, we can
        // just return the existing planned transaction.
        if ($relevant_planned_transaction->start_date->equalTo($start_date) &&
            $relevant_planned_transaction->end_date?->equalTo($end_date)) {
            return collect([$relevant_planned_transaction]);
        }

        $planned_transactions = collect();

        // Otherwise, if the start date are before the specified month and year, create a new
        // planned transaction for the past with the same details as the original planned
        // transaction, but with the end date set to the last day of the previous month.
        if ($relevant_planned_transaction->start_date->lessThan($start_date)) {
            $planned_transactions->push($this->createPlannedTransaction([
                'family_id' => $relevant_planned_transaction->family_id,
                'signature' => $relevant_planned_transaction->signature,
                'description' => $relevant_planned_transaction->description,
                'start_date' => $relevant_planned_transaction->start_date->format('Y-m-d'),
                'end_date' => $start_date->copy()->subDay()->format('Y-m-d'),
                'expected_amount' => $relevant_planned_transaction->expected_amount,
                'type' => $relevant_planned_transaction->type,
            ]));
        }

        // And, if the end date is after the specified month and year, create a new planned
        // transaction for the future with the same details as the original planned transaction,
        // but with the start date set to the first day of the next month and the end date set to
        // the original end date (if it exists). But, if the param $avoid_future is true, we
        // won't create the future planned transaction.
        if (! $avoid_future && ($relevant_planned_transaction->end_date == null || $relevant_planned_transaction->end_date->greaterThan($end_date))) {
            $planned_transactions->push($this->createPlannedTransaction([
                'family_id' => $relevant_planned_transaction->family_id,
                'signature' => $relevant_planned_transaction->signature,
                'description' => $relevant_planned_transaction->description,
                'start_date' => $start_date->copy()->addMonth()->format('Y-m-d'),
                'end_date' => $relevant_planned_transaction->end_date?->format('Y-m-d'),
                'expected_amount' => $relevant_planned_transaction->expected_amount,
                'type' => $relevant_planned_transaction->type,
            ]));
        }

        // Finally, update the existing planned transaction to have the start date set to the
        // first day of the specified month and year and the end date set to the last day of the
        // specified month and year, and return it along with the past and future planned
        // transactions.
        $relevant_planned_transaction->update([
            'start_date' => $start_date->format('Y-m-d'),
            'end_date' => $end_date->format('Y-m-d'),
        ]);
        $planned_transactions->push($relevant_planned_transaction);

        // Before return, order the planned transactions by start date, with the past planned
        // transaction first, then the planned transaction for the specified month and year, and
        // finally the future planned transaction.
        return $planned_transactions->sortBy('start_date')->values();
    }

    /**
     * Get all the planned transactions related to a signature.
     *
     * @return Collection<PlannedTransaction>
     */
    private function getPlannedTransactionsBySignature(string $signature): Collection
    {
        return PlannedTransaction::where('signature', $signature)->get();
    }

    /**
     * Get all the future planned transactions after the specified month and year.
     *
     * @return Collection<PlannedTransaction>
     */
    private function getFuturePlannedTransactions(string $signature, int $month, int $year): Collection
    {
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return PlannedTransaction::where('signature', $signature)
            ->where('start_date', '>', $end_date->format('Y-m-d'))
            ->get();
    }
}
