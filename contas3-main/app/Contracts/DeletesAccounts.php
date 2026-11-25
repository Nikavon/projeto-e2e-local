<?php

declare(strict_types=1);

namespace App\Contracts;

interface DeletesAccounts
{
    /**
     * Deletes an account by its ID.
     */
    public function deleteAccount(int $id): void;
}
