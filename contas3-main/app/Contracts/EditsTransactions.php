<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Support\Collection;

interface EditsTransactions
{
    /**
     * Edits a transaction with the given data.
     *
     * @param  array<string, mixed>  $input
     */
    public function editTransaction(array $input): Transaction;

    /**
     * Split a transaction into multiple transactions. Each transaction have the same data as the
     * original transaction, except for the amount and description. The original transaction will
     * be deleted.
     *
     * @param  array<array<string, mixed>>  $input
     * @return Collection<Transaction>
     */
    public function splitTransaction(Transaction $transaction, array $input): Collection;
}
