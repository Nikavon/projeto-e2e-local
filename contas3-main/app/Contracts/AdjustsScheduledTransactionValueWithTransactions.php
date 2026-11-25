<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ScheduledTransaction;
use App\Models\Transaction;

interface AdjustsScheduledTransactionValueWithTransactions
{
    /**
     * Links the given transaction to the scheduled transaction for the specified month and
     * year, the same way VinculateTransactionsToScheduledTransactions does, so it counts
     * towards the scheduled transaction's balance whenever $sum_to_balance is true. The
     * scheduled transaction is split first, if necessary, so only the isolated month and year
     * is affected.
     *
     * @param  Transaction  $transaction  The transaction to link.
     * @param  ScheduledTransaction  $scheduled_transaction  The scheduled transaction to adjust.
     * @param  int  $month  The month for which the adjustment is to be made.
     * @param  int  $year  The year for which the adjustment is to be made.
     * @return ScheduledTransaction The adjusted scheduled transaction.
     */
    public function adjustScheduledTransactionValueWithTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction, int $month, int $year, bool $sum_to_balance = true): ScheduledTransaction;
}
