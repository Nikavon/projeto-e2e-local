<?php

declare(strict_types=1);

namespace App\Contracts;

interface DeletesScheduledTransactions
{
    /**
     * Deletes a all time scheduled transaction by signature.
     */
    public function deleteAllTimeScheduledTransaction(string $signature): void;

    /**
     * Delete a scheduled transaction for a specific month and year. If necessary, this will update
     * the existing scheduled transaction to end before the month and year.
     */
    public function deleteScheduledTransactionForMonthAndYear(string $signature, int $month, int $year): void;

    /**
     * Delete a scheduled transaction for all future months and years. This will update the existing
     * scheduled transaction to end before the month and year.
     */
    public function deleteScheduledTransactionForAllFutureMonthsAndYears(string $signature, int $month, int $year): void;
}
