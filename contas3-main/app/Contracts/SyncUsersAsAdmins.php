<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface SyncUsersAsAdmins
{
    /**
     * Set user as administrator.
     */
    public function setAsAdmin(User $user): void;

    /**
     * Revoke administrator privileges from user.
     */
    public function revokeAdmin(User $user): void;
}
