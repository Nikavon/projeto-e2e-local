<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface ForcesUsersLogouts
{
    /**
     * Force the user to log out of all sessions.
     */
    public function forceLogout(User $user): void;
}
