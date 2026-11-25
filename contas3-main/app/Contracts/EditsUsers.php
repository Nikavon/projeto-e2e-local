<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface EditsUsers
{
    /**
     * Edit the given user with the provided input.
     *
     * @param  array<string, mixed>  $input
     */
    public function editUser(array $input): User;
}
