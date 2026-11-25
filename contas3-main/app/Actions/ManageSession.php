<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\DestroysUsersSessions;
use App\Contracts\ForcesUsersLogouts;
use App\Models\User;
use Override;

class ManageSession implements DestroysUsersSessions, ForcesUsersLogouts
{
    #[Override]
    public function destroyUserSession(User $user): void
    {
        $user->sessions()->delete();
    }

    #[Override]
    public function forceLogout(User $user): void
    {
        $user->forcedLogouts()->create();
    }
}
