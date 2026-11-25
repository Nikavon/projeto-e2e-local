<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\PlannedTransaction;
use App\Models\Transaction;

interface VinculateTransactionsToPlannedTransactions
{
    /**
     * Attaches a specified transaction to the relevant planned transaction on the specified
     * month and year. A transaction can be attached to more than one planned transaction.
     * $sum_to_balance controls whether the linked transaction's amount counts towards the
     * planned transaction's balance (see GetsPlannedTransactionValues and GetsAmounts).
     */
    public function attachTransactionToPlannedTransaction(Transaction $transaction, PlannedTransaction $planned_transaction, int $month, int $year, bool $sum_to_balance = true): void;

    /**
     * Detaches a specified transaction from the given planned transaction.
     */
    public function detachTransactionFromPlannedTransaction(Transaction $transaction, PlannedTransaction $planned_transaction): void;
}
