<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Support\Collection;

interface RemovesDuplicatedTransactions
{
    /**
     * Detect duplicates based on the import_hash field of the transactions. This method should return a list of
     * transactions that aren't duplicates, meaning they don't have the same import_hash as any existing transaction
     * in the database.
     *
     * @param  Collection<Transaction>  $transactions
     * @return Collection<Transaction>
     */
    public function removeDuplicateTransactions(Collection $transactions): Collection;
}
