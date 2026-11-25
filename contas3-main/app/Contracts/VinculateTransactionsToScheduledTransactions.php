<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ScheduledTransaction;
use App\Models\Transaction;

interface VinculateTransactionsToScheduledTransactions
{
    /**
     * Attaches a specified transaction to the relevant scheduled transaction on the specified
     * month and year. A transaction can be attached to more than one scheduled transaction.
     * $sum_to_balance controls whether the linked transaction's amount counts towards the
     * scheduled transaction's balance (see GetsScheduledTransactionValues and GetsAmounts).
     */
    public function attachTransactionToScheduledTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction, int $month, int $year, bool $sum_to_balance = true): void;

    /**
     * Detaches a specified transaction from the given scheduled transaction.
     */
    public function detachTransactionFromScheduledTransaction(Transaction $transaction, ScheduledTransaction $scheduled_transaction): void;
}
