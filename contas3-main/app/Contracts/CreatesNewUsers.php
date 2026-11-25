<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface CreatesNewUsers
{
    /**
     * Creates a new user with the provided input.
     *
     * @param  array<string, mixed>  $input
     */
    public function createUser(array $input): User;
}
