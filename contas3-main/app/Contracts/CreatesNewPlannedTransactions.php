<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\PlannedTransaction;

interface CreatesNewPlannedTransactions
{
    /**
     * Create a new planned transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function createPlannedTransaction(array $input): PlannedTransaction;
}
