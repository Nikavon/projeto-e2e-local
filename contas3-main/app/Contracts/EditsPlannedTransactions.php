<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\PlannedTransaction;

interface EditsPlannedTransactions
{
    /**
     * Edit an existing planned transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function editAllTimePlannedTransaction(string $signature, array $input): void;

    /**
     * Edit a planned transaction for a specific month and year. If necessary, this will create new planned transactions
     * to isolate the month and year, and update the isolated planned transaction with the new details.
     *
     * @param  array<string, mixed>  $input
     */
    public function editPlannedTransactionForMonthAndYear(string $signature, array $input, int $month, int $year): PlannedTransaction;

    /**
     * Edit a planned transaction for all future months and years.
     *
     * @param  array<string, mixed>  $input
     */
    public function editPlannedTransactionForAllFutureMonthsAndYears(string $signature, array $input, int $month, int $year): PlannedTransaction;
}
