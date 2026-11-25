<?php

declare(strict_types=1);

namespace App\Contracts;

interface DeletesPlannedTransactions
{
    /**
     * Deletes a all time planned transaction by signature.
     */
    public function deleteAllTimePlannedTransaction(string $signature): void;

    /**
     * Delete a planned transaction for a specific month and year. If necessary, this will update the
     * existing planned transaction to end before the month and year.
     */
    public function deletePlannedTransactionForMonthAndYear(string $signature, int $month, int $year): void;

    /**
     * Delete a planned transaction for all future months and years. This will update the existing planned transaction
     * to end before the month and year.
     */
    public function deletePlannedTransactionForAllFutureMonthsAndYears(string $signature, int $month, int $year): void;
}
