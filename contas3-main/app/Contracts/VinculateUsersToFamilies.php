<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use App\Models\User;

interface VinculateUsersToFamilies
{
    /**
     * Vinculate a user to a family.
     */
    public function attachUserToFamily(User $user, Family $family): void;

    /**
     * Detach a user from a family.
     */
    public function detachUserFromFamily(User $user, Family $family): void;
}
