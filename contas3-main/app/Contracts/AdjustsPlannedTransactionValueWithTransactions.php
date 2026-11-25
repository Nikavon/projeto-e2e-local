<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\PlannedTransaction;
use App\Models\Transaction;

interface AdjustsPlannedTransactionValueWithTransactions
{
    /**
     * Links the given transaction to the planned transaction for the specified month and year,
     * the same way VinculateTransactionsToPlannedTransactions does, so it counts towards the
     * planned transaction's balance whenever $sum_to_balance is true. The planned transaction
     * is split first, if necessary, so only the isolated month and year is affected.
     *
     * @param  Transaction  $transaction  The transaction to link.
     * @param  PlannedTransaction  $planned_transaction  The planned transaction to adjust.
     * @param  int  $month  The month for which the adjustment is to be made.
     * @param  int  $year  The year for which the adjustment is to be made.
     * @return PlannedTransaction The adjusted planned transaction.
     */
    public function adjustPlannedTransactionValueWithTransaction(Transaction $transaction, PlannedTransaction $planned_transaction, int $month, int $year, bool $sum_to_balance = true): PlannedTransaction;
}
