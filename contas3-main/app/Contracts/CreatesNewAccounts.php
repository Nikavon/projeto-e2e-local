<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Account;

interface CreatesNewAccounts
{
    /**
     * Create a new bank account.
     *
     * @param  array<string, string>  $input
     */
    public function createAccount(array $input): Account;
}
