<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Contracts\GetsPlannedTransactionValues;
use App\Contracts\GetsScheduledTransactionValues;
use App\Enums\FlowTypes;
use App\Models\PlannedTransaction;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Shared balance-math helpers, factored out of GetAmount so the month-scoped GetAmount and
 * the year-scoped GetYearAmount run the exact same double-counting guard and origin-splitting
 * logic over whichever month's already-fetched collections they are given, and can never drift
 * apart. Nothing here fetches data - callers pass in one month's transactions, scheduled
 * transactions and planned transactions and get back the same figures GetAmount always did.
 */
trait AmountsUtils
{
    use TransactionsUtils;

    /**
     * Remove transactions covered by a scheduled transaction that is included in the totals this
     * month: linked to it (whatever the link's sum_to_balance is - the scheduler's value already
     * covers that money) and running in the same direction as the scheduler. The same goes for
     * an included planned transaction, but only through a sum_to_balance link. A transaction
     * running against the direction of its scheduler/planning is never covered: it only raises
     * what that row has to cover, so it is real income/outcome and keeps counting as such. The
     * same holds for a transaction whose linked scheduler/planning isn't included this month, or
     * whose only planning links have sum_to_balance = false - otherwise its amount would be
     * silently dropped from the total on both sides.
     *
     * @param  Collection<Transaction>  $transactions
     * @param  Collection<ScheduledTransaction>  $included_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $included_planned_transactions
     * @return Collection<Transaction>
     */
    protected function removeTransactionsCoveredByTotals(Collection $transactions, Collection $included_scheduled_transactions, Collection $included_planned_transactions): Collection
    {
        // $transactions is a plain Support\Collection (see GetsTransactions), so wrap it in an
        // Eloquent Collection to batch-load the pivot relations in two queries instead of one
        // per transaction; the underlying Transaction instances are shared by reference, so
        // $transactions itself ends up with the relations loaded too.
        EloquentCollection::make($transactions)->loadMissing('scheduled_transactions', 'planned_transactions');

        $included_scheduled_transaction_ids = $included_scheduled_transactions->pluck('id');
        $included_planned_transaction_ids = $included_planned_transactions->pluck('id');

        return $transactions->filter(function (Transaction $transaction) use ($included_scheduled_transaction_ids, $included_planned_transaction_ids) {
            $covered_by_scheduler = $transaction->scheduled_transactions
                ->contains(fn (ScheduledTransaction $scheduled_transaction) => $included_scheduled_transaction_ids->contains($scheduled_transaction->id)
                    && $this->runsInSameDirection($transaction, in_array($scheduled_transaction->type, $this->positiveTransactionTypes())));

            $covered_by_planning = $transaction->planned_transactions
                ->contains(fn (PlannedTransaction $planned_transaction) => $planned_transaction->pivot->sum_to_balance
                    && $included_planned_transaction_ids->contains($planned_transaction->id)
                    && $this->runsInSameDirection($transaction, $planned_transaction->type === FlowTypes::INCOME));

            return ! $covered_by_scheduler && ! $covered_by_planning;
        });
    }

    private function runsInSameDirection(Transaction $transaction, bool $row_is_positive): bool
    {
        return in_array($transaction->type, $row_is_positive ? $this->positiveTransactionTypes() : $this->negativeTransactionTypes());
    }

    /**
     * The net amount of a month's already-fetched transactions, schedulers and plannings:
     * exactly what GetsAmounts::getAmountOnMonthByFamily() computes, factored out so
     * GetYearAmount can reuse it per month and never drift from the month-scoped figure.
     *
     * @param  Collection<Transaction>  $transactions
     * @param  Collection<ScheduledTransaction>  $included_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $included_planned_transactions
     */
    protected function netAmount(Collection $transactions, Collection $included_scheduled_transactions, Collection $included_planned_transactions): float
    {
        $transactions = $this->removeTransactionsCoveredByTotals($transactions, $included_scheduled_transactions, $included_planned_transactions);

        $transactions_amount = $transactions->sum('amount');
        $scheduled_transactions_amount = $included_scheduled_transactions->map(fn ($scheduled_transaction) => app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction))->sum();
        $planned_transactions_amount = $included_planned_transactions->map(fn ($planned_transaction) => app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction))->sum();

        return (float) ($transactions_amount + $scheduled_transactions_amount + $planned_transactions_amount);
    }

    /**
     * Split a month's already-fetched entries transactions, schedulers and plannings into the
     * signed entries total by origin. The three values always sum to that month's total
     * entries.
     *
     * @param  Collection<Transaction>  $transactions
     * @param  Collection<ScheduledTransaction>  $included_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $included_planned_transactions
     * @return array{scheduled: float, planned: float, unknown: float}
     */
    protected function entriesAmountByOrigin(Collection $transactions, Collection $included_scheduled_transactions, Collection $included_planned_transactions): array
    {
        $transactions = $this->removeTransactionsCoveredByTotals($transactions, $included_scheduled_transactions, $included_planned_transactions);

        return $this->sumAmountsByOrigin(
            $transactions,
            $included_scheduled_transactions,
            $included_planned_transactions,
            $included_scheduled_transactions->filter(fn ($scheduled_transaction) => in_array($scheduled_transaction->type, $this->positiveTransactionTypes())),
            $included_planned_transactions->filter(fn ($planned_transaction) => $planned_transaction->type === FlowTypes::INCOME),
        );
    }

    /**
     * Split a month's already-fetched exits transactions, schedulers and plannings into the
     * signed exits total by origin. The three values always sum to that month's total exits.
     *
     * @param  Collection<Transaction>  $transactions
     * @param  Collection<ScheduledTransaction>  $included_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $included_planned_transactions
     * @return array{scheduled: float, planned: float, unknown: float}
     */
    protected function exitsAmountByOrigin(Collection $transactions, Collection $included_scheduled_transactions, Collection $included_planned_transactions): array
    {
        $transactions = $this->removeTransactionsCoveredByTotals($transactions, $included_scheduled_transactions, $included_planned_transactions);

        return $this->sumAmountsByOrigin(
            $transactions,
            $included_scheduled_transactions,
            $included_planned_transactions,
            $included_scheduled_transactions->filter(fn ($scheduled_transaction) => in_array($scheduled_transaction->type, $this->negativeTransactionTypes())),
            $included_planned_transactions->filter(fn ($planned_transaction) => $planned_transaction->type === FlowTypes::OUTCOME),
        );
    }

    /**
     * The transactions that are left after removeTransactionsCoveredByTotals() still belong to
     * the scheduled bucket when linked to an included scheduler (an opposite-direction link), or
     * to the planned bucket when linked to any planning through sum_to_balance - whether or not
     * plannings are included in the totals, so the spending still shows as planned - never to
     * unknown. The scheduler/planning collections are split in two: the unfiltered ones decide
     * where a transaction goes, the type-filtered ones are the ones whose final value is summed.
     *
     * @param  Collection<Transaction>  $transactions
     * @param  Collection<ScheduledTransaction>  $included_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $included_planned_transactions
     * @param  Collection<ScheduledTransaction>  $summed_scheduled_transactions
     * @param  Collection<PlannedTransaction>  $summed_planned_transactions
     * @return array{scheduled: float, planned: float, unknown: float}
     */
    private function sumAmountsByOrigin(Collection $transactions, Collection $included_scheduled_transactions, Collection $included_planned_transactions, Collection $summed_scheduled_transactions, Collection $summed_planned_transactions): array
    {
        $included_scheduled_transaction_ids = $included_scheduled_transactions->pluck('id');

        $linked_to_scheduler = $transactions->filter(fn (Transaction $transaction) => $transaction->scheduled_transactions
            ->contains(fn (ScheduledTransaction $scheduled_transaction) => $included_scheduled_transaction_ids->contains($scheduled_transaction->id)));
        $linked_to_planning = $transactions->diff($linked_to_scheduler)->filter(fn (Transaction $transaction) => $transaction->planned_transactions
            ->contains(fn (PlannedTransaction $planned_transaction) => $planned_transaction->pivot->sum_to_balance));
        $unknown = $transactions->diff($linked_to_scheduler)->diff($linked_to_planning);

        $scheduled_transactions_amount = $summed_scheduled_transactions->map(fn ($scheduled_transaction) => app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction))->sum();
        $planned_transactions_amount = $summed_planned_transactions->map(fn ($planned_transaction) => app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction))->sum();

        return [
            'scheduled' => (float) ($scheduled_transactions_amount + $linked_to_scheduler->sum('amount')),
            'planned' => (float) ($planned_transactions_amount + $linked_to_planning->sum('amount')),
            'unknown' => (float) $unknown->sum('amount'),
        ];
    }
}
