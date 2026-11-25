<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Account;

interface EditsAccounts
{
    /**
     * Edit a account with the given input.
     *
     * @param  array<string, mixed>  $input
     */
    public function editAccount(array $input): Account;
}
