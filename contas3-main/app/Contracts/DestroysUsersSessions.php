<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface DestroysUsersSessions
{
    /**
     * Destroy the user's sessions.
     */
    public function destroyUserSession(User $user): void;
}
