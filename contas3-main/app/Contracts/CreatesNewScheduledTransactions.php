<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ScheduledTransaction;

interface CreatesNewScheduledTransactions
{
    /**
     * Create a new scheduled transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function createScheduledTransaction(array $input): ScheduledTransaction;
}
