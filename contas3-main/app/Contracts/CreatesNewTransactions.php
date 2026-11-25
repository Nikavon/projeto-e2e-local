<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Support\Collection;

interface CreatesNewTransactions
{
    /**
     * Create a new transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function createTransaction(array $input): Transaction;

    /**
     * Bulk create transactions.
     *
     * @param  array<array<string, mixed>>  $input
     * @return Collection<Transaction>
     */
    public function createTransactions(array $input): Collection;
}
