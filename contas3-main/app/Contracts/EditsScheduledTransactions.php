<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ScheduledTransaction;

interface EditsScheduledTransactions
{
    /**
     * Edit an existing scheduled transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function editAllTimeScheduledTransaction(string $signature, array $input): void;

    /**
     * Edit a scheduled transaction for a specific month and year. If necessary, this will create
     * new scheduled transactions to isolate the month and year, and update the isolated scheduled
     * transaction with the new details.
     *
     * @param  array<string, mixed>  $input
     */
    public function editScheduledTransactionForMonthAndYear(string $signature, array $input, int $month, int $year): ScheduledTransaction;

    /**
     * Edit a scheduled transaction for all future months and years.
     *
     * @param  array<string, mixed>  $input
     */
    public function editScheduledTransactionForAllFutureMonthsAndYears(string $signature, array $input, int $month, int $year): ScheduledTransaction;
}
