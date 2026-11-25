<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\ScheduledTransactionsUtils;
use App\Concerns\ScheduledTransactionValidationRules;
use App\Concerns\TransactionsUtils;
use App\Contracts\AdjustsScheduledTransactionValueWithTransactions;
use App\Contracts\CreatesNewScheduledTransactions;
use App\Contracts\DeletesScheduledTransactions;
use App\Contracts\EditsScheduledTransactions;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsScheduledTransactionStatuses;
use App\Contracts\GetsScheduledTransactionValues;
use App\Contracts\GetsScheduledTransactionYearSummaries;
use App\Contracts\VinculateTransactionsToScheduledTransactions;
use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Models\Family;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use LogicException;
use Override;

class ManageScheduledTransaction implements AdjustsScheduledTransactionValueWithTransactions, CreatesNewScheduledTransactions, DeletesScheduledTransactions, EditsScheduledTransactions, GetsScheduledTransactions, GetsScheduledTransactionStatuses, GetsScheduledTransactionValues, GetsScheduledTransactionYearSummaries, VinculateTransactionsToScheduledTransactions
{
    use ScheduledTransactionsUtils, ScheduledTransactionValidationRules, TransactionsUtils;

    #[Override]
    public function createScheduledTransaction(array $input): ScheduledTransaction
    {
        Validator::make($input, $this->scheduledTransactionRules())->validate();

        return ScheduledTransaction::create([
            'family_id' => $input['family_id'],
            'signature' => $input['signature'],
            'description' => $input['description'],
            'start_date' => $this->prepateStartDate($input['start_date']),
            'end_date' => $this->prepareEndDate($input['end_date']),
            'expected_date' => $input['expected_date'],
            'expected_amount' => $this->convertAmountBasedOnType($input['expected_amount'], $input['type']),
            'type' => $this->prepareType($input['type']),
        ]);
    }

    #[Override]
    public function deleteAllTimeScheduledTransaction(string $signature): void
    {
        $scheduled_transactions = $this->getScheduledTransactionsBySignature($signature);

        foreach ($scheduled_transactions as $scheduled_transaction) {
            $scheduled_transaction->delete();
        }
    }

    #[Override]
    public function deleteScheduledTransactionForMonthAndYear(string $signature, int $month, int $year): void
    {
        // Check if the relevant scheduled transaction exists for the specified month and year. If
        // not, we can throw an exception.
        $relevant_scheduled_transaction = $this->findScheduledTransaction($signature, $month, $year);

        if (! $relevant_scheduled_transaction) {
            throw new Exception('Scheduled transaction not found for the specified month and year.');
        }

        // Split the scheduled transaction for the specified month and year, if necessary, to
        // isolate the scheduled transaction for the month and year, and then delete it.
        $scheduled_transactions = $this->isolateScheduledTransactionForMonthAndYear($signature, $month, $year);
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($scheduled_transactions as $scheduled_transaction) {
            if ($scheduled_transaction->start_date->equalTo($start_date) && $scheduled_transaction->end_date?->equalTo($end_date)) {
                $scheduled_transaction->delete();

                return;
            }
        }
    }

    #[Override]
    public function deleteScheduledTransactionForAllFutureMonthsAndYears(string $signature, int $month, int $year): void
    {
        // Check if the relevant scheduled transaction exists for the specified month and year. If
        // not, we can throw an exception.
        $relevant_scheduled_transaction = $this->findScheduledTransaction($signature, $month, $year);

        if (! $relevant_scheduled_transaction) {
            throw new Exception('Scheduled transaction not found for the specified month and year.');
        }

        // Truncate the end date to the last day of the previous month. But, if that would fall
        // before the scheduled transaction's own start date, it no longer covers any month at
        // all, so delete it instead of leaving a dangling row with end_date < start_date.
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $new_end_date = $start_date->copy()->subDay();
        if ($new_end_date->lessThan($relevant_scheduled_transaction->start_date)) {
            $relevant_scheduled_transaction->delete();
        } else {
            $relevant_scheduled_transaction->update(['end_date' => $new_end_date->format('Y-m-d')]);
        }

        $future_scheduled_transactions = $this->getFutureScheduledTransactions($signature, $month, $year);
        foreach ($future_scheduled_transactions as $scheduled_transaction) {
            $scheduled_transaction->delete();
        }
    }

    #[Override]
    public function editAllTimeScheduledTransaction(string $signature, array $input): void
    {
        Validator::make($input, [
            ...$this->scheduledTransactionRules(),
            'signature' => ['nullable'], // ignore the signature for validation
        ])->validate();

        $scheduled_transactions = $this->getScheduledTransactionsBySignature($signature);

        foreach ($scheduled_transactions as $scheduled_transaction) {
            $scheduled_transaction->update([
                'signature' => $signature,
                'description' => $input['description'],
                'start_date' => $input['start_date'],
                'end_date' => $input['end_date'] ?? null,
                'expected_date' => $input['expected_date'],
                'expected_amount' => $this->convertAmountBasedOnType($input['expected_amount'], $input['type']),
                'type' => $this->prepareType($input['type']),
            ]);
        }
    }

    #[Override]
    public function editScheduledTransactionForMonthAndYear(string $signature, array $input, int $month, int $year): ScheduledTransaction
    {
        Validator::make($input, [
            ...$this->scheduledTransactionRules(),
            'signature' => ['nullable'], // ignore the signature
        ])->validate();

        $scheduled_transaction = $this->findScheduledTransaction($signature, $month, $year);

        if (! $scheduled_transaction) {
            throw new Exception('Scheduled transaction not found for the specified month and year.');
        }

        // Split the scheduled transaction for the specified month and year, if necessary, to
        // isolate the scheduled transaction for the month and year, and then update it with
        // the new details.
        $scheduled_transactions = $this->isolateScheduledTransactionForMonthAndYear($signature, $month, $year);

        // Edit the scheduled transaction for the specified month and year with the new details.
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($scheduled_transactions as $scheduled_transaction) {
            if ($scheduled_transaction->start_date->equalTo($start_date) && $scheduled_transaction->end_date?->equalTo($end_date)) {
                $scheduled_transaction->update([
                    'description' => $input['description'],
                    'expected_date' => $input['expected_date'],
                    'expected_amount' => $this->convertAmountBasedOnType($input['expected_amount'], $input['type']),
                    'type' => $this->prepareType($input['type']),
                ]);

                return $scheduled_transaction;
            }
        }

        throw new LogicException('Scheduled transaction not found for the specified month and year after isolation.');
    }

    #[Override]
    public function editScheduledTransactionForAllFutureMonthsAndYears(string $signature, array $input, int $month, int $year): ScheduledTransaction
    {
        Validator::make($input, [
            ...$this->scheduledTransactionRules(),
            'signature' => ['nullable'], // ignore the signature
        ])->validate();

        $scheduled_transaction = $this->findScheduledTransaction($signature, $month, $year);

        if (! $scheduled_transaction) {
            throw new Exception('Scheduled transaction not found for the specified month and year.');
        }

        // Update the scheduled transaction for the specified month and year with the new details
        $scheduled_transaction->update([
            'description' => $input['description'],
            'expected_date' => $input['expected_date'],
            'expected_amount' => $this->convertAmountBasedOnType($input['expected_amount'], $input['type']),
            'type' => $this->prepareType($input['type']),
        ]);

        // If exists any future scheduled transaction with the same signature, update it with the
        // new details as well.
        $future_scheduled_transactions = $this->getFutureScheduledTransactions($signature, $month, $year);
        foreach ($future_scheduled_transactions as $future_scheduled_transaction) {
            $future_scheduled_transaction->update([
                'description' => $input['description'],
                'expected_date' => $input['expected_date'],
                'expected_amount' => $this->convertAmountBasedOnType($input['expected_amount'], $input['type']),
                'type' => $this->prepareType($input['type']),
            ]);
        }

        return $scheduled_transaction;
    }

    #[Override]
    public function getScheduledTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return $family->scheduled_transactions()
            ->with('transactions')
            ->where('start_date', '<=', $start_date->format('Y-m-d'))
            ->where(function (Builder $query) use ($end_date) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $end_date->format('Y-m-d'));
            })
            ->get();
    }

    #[Override]
    public function getScheduledTransactionsByYearByFamily(Family $family, int $year): Collection
    {
        $year_start = $this->calculateStartDateOfMonthAndYear(1, $year);
        $year_end = $this->calculateEndDateOfMonthAndYear(12, $year);

        // Coarse SQL prefilter: every row that overlaps the year at all.
        $rows = $family->scheduled_transactions()
            ->with('transactions')
            ->where('start_date', '<=', $year_end->format('Y-m-d'))
            ->where(function (Builder $query) use ($year_start) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $year_start->format('Y-m-d'));
            })
            ->get();

        // Exact per-month predicate, identical to getScheduledTransactionsByMonthByFamily(): a
        // row is the occurrence for month M only if it fully covers month M, not merely overlaps it.
        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($rows, $year) {
            $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
            $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

            return [$month => $rows->filter(fn (ScheduledTransaction $row) => $row->start_date->lessThanOrEqualTo($start_date)
                && ($row->end_date === null || $row->end_date->greaterThanOrEqualTo($end_date)))->values()];
        });
    }

    #[Override]
    public function findScheduledTransaction(string $signature, int $month, int $year): ?ScheduledTransaction
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return ScheduledTransaction::where('signature', $signature)
            ->where('start_date', '<=', $start_date->format('Y-m-d'))
            ->where(function (Builder $query) use ($end_date) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $end_date->format('Y-m-d'));
            })
            ->first();
    }

    #[Override]
    public function getPaymentStatus(ScheduledTransaction $scheduledTransaction, int $expected_payment_month, int $expected_payment_year, CarbonInterface $targetDate): ScheduledTransactionPaymentStatuses
    {
        $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduledTransaction);

        if ($balance == 0 || (in_array($scheduledTransaction->type, $this->positiveTransactionTypes()) && $balance < 0) || (in_array($scheduledTransaction->type, $this->negativeTransactionTypes()) && $balance > 0)) {
            return ScheduledTransactionPaymentStatuses::PAID;
        }

        // Adjust the expected date month and year, clamping the day so a day-29/30/31
        // expected date doesn't overflow into the following month (e.g. Jan 31 into Feb).
        $days_in_expected_month = Carbon::create($expected_payment_year, $expected_payment_month)->daysInMonth();
        $expected_day = min($scheduledTransaction->expected_date->day, $days_in_expected_month);
        $expected_date = $scheduledTransaction->expected_date->clone()->setDate($expected_payment_year, $expected_payment_month, $expected_day);

        if ($expected_date->lessThan($targetDate)) {
            return ScheduledTransactionPaymentStatuses::OVERDUE;
        }

        return ScheduledTransactionPaymentStatuses::PENDING;
    }

    #[Override]
    public function getScheduledTransactionBalance(ScheduledTransaction $scheduledTransaction): float
    {
        $paid_amount = $scheduledTransaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance)
            ->sum('amount');

        return $scheduledTransaction->expected_amount - $paid_amount;
    }

    #[Override]
    public function getScheduledTransactionFinalValue(ScheduledTransaction $scheduledTransaction): float
    {
        $linked_transactions = $scheduledTransaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance);

        $sum_of_transactions = $linked_transactions->sum('amount');

        // A linked transaction running against the scheduler's own direction raises what it
        // still has to cover, so it moves expected_amount further from zero instead of being
        // treated as a (partial) payment towards it.
        $scheduler_is_positive = in_array($scheduledTransaction->type, $this->positiveTransactionTypes());
        $opposite_direction_sum = $linked_transactions
            ->filter(fn (Transaction $transaction) => $scheduler_is_positive
                ? in_array($transaction->type, $this->negativeTransactionTypes())
                : in_array($transaction->type, $this->positiveTransactionTypes()))
            ->sum('amount');
        $expectation = $scheduledTransaction->expected_amount - $opposite_direction_sum;

        if ($scheduler_is_positive) {
            return max($sum_of_transactions, $expectation);
        } elseif (in_array($scheduledTransaction->type, $this->negativeTransactionTypes())) {
            return min($sum_of_transactions, $expectation);
        }

        throw new LogicException("Scheduled transaction type {$scheduledTransaction->type->value} is not recognized as a positive or negative transaction type.");
    }

    #[Override]
    public function getScheduledTransactionActualValue(ScheduledTransaction $scheduledTransaction): float
    {
        $paid_amount = $scheduledTransaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance)
            ->sum('amount');

        return (float) $paid_amount;
    }

    #[Override]
    public function getScheduledTransactionActualDate(ScheduledTransaction $scheduledTransaction): ?CarbonInterface
    {
        return $scheduledTransaction->transactions
            ->filter(fn (Transaction $transaction) => $transaction->pivot->sum_to_balance)
            ->map(fn (Transaction $transaction) => $transaction->debit_date ?? $transaction->payment_date)
            ->filter()
            ->sort()
            ->last();
    }

    #[Override]
    public function getScheduledTransactionYearSummariesByFamily(Family $family, int $year, CarbonInterface $target_date): Collection
    {
        $rows_by_month = $this->getScheduledTransactionsByYearByFamily($family, $year);

        // Group every row of the year by signature - the same row appears under every month it
        // covers, and one logical scheduler can be several different rows across the year.
        $entries_by_signature = collect();
        foreach ($rows_by_month as $month => $rows) {
            foreach ($rows as $row) {
                $entries_by_signature->put(
                    $row->signature,
                    $entries_by_signature->get($row->signature, collect())->push(['month' => $month, 'row' => $row]),
                );
            }
        }

        return $entries_by_signature->map(function (Collection $entries, string $signature) use ($year, $target_date) {
            $months = array_fill_keys(range(1, 12), null);
            $total_expected_amount = 0.0;
            $total_final_value = 0.0;
            $total_actual_value = 0.0;
            $status_counts = [];

            foreach ($entries as $entry) {
                $month = $entry['month'];
                $row = $entry['row'];

                $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus($row, $month, $year, $target_date);
                $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($row);
                $actual_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualValue($row);

                $months[$month] = [
                    'scheduled_transaction' => $row,
                    'status' => $status,
                    'expected_amount' => $row->expected_amount,
                    'final_value' => $final_value,
                    'actual_value' => $actual_value,
                ];

                $total_expected_amount += $row->expected_amount;
                $total_final_value += $final_value;
                $total_actual_value += $actual_value;
                $status_counts[$status->value] = ($status_counts[$status->value] ?? 0) + 1;
            }

            // description, type and expected_amount are taken from the row covering the latest
            // month of the year, since editing one month can leave them differing per row.
            $latest_row = $entries->sortByDesc('month')->first()['row'];

            return [
                'signature' => $signature,
                'description' => $latest_row->description,
                'type' => $latest_row->type,
                'expected_amount' => $latest_row->expected_amount,
                'final_value' => $months[$entries->sortByDesc('month')->first()['month']]['final_value'],
                'months' => $months,
                'total_expected_amount' => $total_expected_amount,
                'total_final_value' => $total_final_value,
                'total_actual_value' => $total_actual_value,
                'status_counts' => $status_counts,
            ];
        })->values();
    }

    #[Override]
    public function attachTransactionToScheduledTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction, int $month, int $year, bool $sum_to_balance = true): void
    {
        $scheduled_transaction = $this->findIsolatedScheduledTransactionForMonthAndYear($scheduled_transaction->signature, $month, $year);

        $scheduled_transaction->transactions()->syncWithoutDetaching([
            $transaction->id => ['sum_to_balance' => $sum_to_balance],
        ]);
    }

    #[Override]
    public function detachTransactionFromScheduledTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction): void
    {
        $scheduled_transaction->transactions()->detach($transaction->id);
    }

    #[Override]
    public function adjustScheduledTransactionValueWithTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction, int $month, int $year, bool $sum_to_balance = true): ScheduledTransaction
    {
        // Isolate the scheduled transaction for the specified month and year, if necessary, so
        // only that month is affected by the adjustment.
        $scheduled_transaction = $this->findIsolatedScheduledTransactionForMonthAndYear($scheduled_transaction->signature, $month, $year);

        $scheduled_transaction->transactions()->syncWithoutDetaching([
            $transaction->id => ['sum_to_balance' => $sum_to_balance],
        ]);

        return $scheduled_transaction;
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
     * Isolate a scheduled transaction on the specified month and year, if necessary, and return
     * the resulting scheduled transaction that covers exactly that month and year.
     */
    private function findIsolatedScheduledTransactionForMonthAndYear(string $signature, int $month, int $year): ScheduledTransaction
    {
        $scheduled_transactions = $this->isolateScheduledTransactionForMonthAndYear($signature, $month, $year);

        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        foreach ($scheduled_transactions as $scheduled_transaction) {
            if ($scheduled_transaction->start_date->equalTo($start_date) && $scheduled_transaction->end_date?->equalTo($end_date)) {
                return $scheduled_transaction;
            }
        }

        throw new LogicException('Scheduled transaction not found for the specified month and year after isolation.');
    }

    /**
     * Isolate a scheduled transaction on specific month on the year. It will return up to three
     * scheduled transactions, one for the past, one for the specific month on the year and one
     * for the future. In some cases, we don't need the future scheduled transaction. So, to avoid
     * the creation of a future scheduled transaction that will never be used, set the param
     * $avoid_future to true.
     *
     * @return Collection<ScheduledTransaction>
     */
    private function isolateScheduledTransactionForMonthAndYear(string $signature, int $month, int $year, bool $avoid_future = false): Collection
    {
        $start_date = $this->calculateStartDateOfMonthAndYear($month, $year);
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);
        $relevant_scheduled_transaction = $this->findScheduledTransaction($signature, $month, $year);

        // If the relevant scheduled transaction doesn't exist, we can throw an exception.
        if (! $relevant_scheduled_transaction) {
            throw new Exception('Scheduled transaction not found for the specified month and year.');
        }

        // If the start date and end date are both within the specified month and year, we can
        // just return the existing scheduled transaction.
        if ($relevant_scheduled_transaction->start_date->equalTo($start_date) &&
            $relevant_scheduled_transaction->end_date?->equalTo($end_date)) {
            return collect([$relevant_scheduled_transaction]);
        }

        $scheduled_transactions = collect();

        // Otherwise, if the start date are before the specified month and year, create a new
        // scheduled transaction for the past with the same details as the original scheduled
        // transaction, but with the end date set to the last day of the previous month.
        if ($relevant_scheduled_transaction->start_date->lessThan($start_date)) {
            $scheduled_transactions->push($this->createScheduledTransaction([
                'family_id' => $relevant_scheduled_transaction->family_id,
                'signature' => $relevant_scheduled_transaction->signature,
                'description' => $relevant_scheduled_transaction->description,
                'start_date' => $relevant_scheduled_transaction->start_date->format('Y-m-d'),
                'end_date' => $start_date->copy()->subDay()->format('Y-m-d'),
                'expected_date' => $relevant_scheduled_transaction->expected_date->format('Y-m-d'),
                'expected_amount' => $relevant_scheduled_transaction->expected_amount,
                'type' => $relevant_scheduled_transaction->type,
            ]));
        }

        // And, if the end date is after the specified month and year, create a new scheduled
        // transaction for the future with the same details as the original scheduled transaction,
        // but with the start date set to the first day of the next month and the end date set to
        // the original end date (if it exists). But, if the param $avoid_future is true, we won't
        // create the future scheduled transaction.
        if (! $avoid_future && ($relevant_scheduled_transaction->end_date == null || $relevant_scheduled_transaction->end_date->greaterThan($end_date))) {
            $scheduled_transactions->push($this->createScheduledTransaction([
                'family_id' => $relevant_scheduled_transaction->family_id,
                'signature' => $relevant_scheduled_transaction->signature,
                'description' => $relevant_scheduled_transaction->description,
                'start_date' => $start_date->copy()->addMonth()->format('Y-m-d'),
                'end_date' => $relevant_scheduled_transaction->end_date?->format('Y-m-d'),
                'expected_date' => $relevant_scheduled_transaction->expected_date->format('Y-m-d'),
                'expected_amount' => $relevant_scheduled_transaction->expected_amount,
                'type' => $relevant_scheduled_transaction->type,
            ]));
        }

        // Finally, update the existing scheduled transaction to have the start date set to the first
        // day of the specified month and year and the end date set to the last day of the specified
        // month and year, and return it along with the past and future scheduled transactions.
        $relevant_scheduled_transaction->update([
            'start_date' => $start_date->format('Y-m-d'),
            'end_date' => $end_date->format('Y-m-d'),
        ]);
        $scheduled_transactions->push($relevant_scheduled_transaction);

        // Before return, order the scheduled transactions by start date, with the past scheduled
        // transaction first, then the scheduled transaction for the specified month and year,
        // and finally the future scheduled transaction.
        return $scheduled_transactions->sortBy('start_date')->values();
    }

    /**
     * Get all the scheduled transactions related to a signature.
     *
     * @return Collection<ScheduledTransaction>
     */
    private function getScheduledTransactionsBySignature(string $signature): Collection
    {
        return ScheduledTransaction::where('signature', $signature)->get();
    }

    /**
     * Get all the future scheduled transactions after the specified month and year.
     *
     * @return Collection<ScheduledTransaction>
     */
    private function getFutureScheduledTransactions(string $signature, int $month, int $year): Collection
    {
        $end_date = $this->calculateEndDateOfMonthAndYear($month, $year);

        return ScheduledTransaction::where('signature', $signature)
            ->where('start_date', '>', $end_date->format('Y-m-d'))
            ->get();
    }
}
