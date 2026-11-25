<?php

declare(strict_types=1);

namespace App\Contracts;

interface DeletesTransactions
{
    /**
     * Deletes a transaction by its ID.
     */
    public function deleteTransaction(int $id): void;
}
