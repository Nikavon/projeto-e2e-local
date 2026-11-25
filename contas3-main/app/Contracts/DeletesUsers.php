<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface DeletesUsers
{
    /**
     * Deletes the given user.
     */
    public function deleteUser(User $user): void;
}
