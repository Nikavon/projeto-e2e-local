<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use App\Models\User;

interface JoinsFamilies
{
    /**
     * Enter a family by its invite code.
     */
    public function joinFamilyByInviteCode(User $user, string $invite_code): Family;
}
