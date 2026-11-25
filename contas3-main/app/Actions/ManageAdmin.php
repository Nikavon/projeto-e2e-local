<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\SyncUsersAsAdmins;
use App\Models\User;
use Override;

class ManageAdmin implements SyncUsersAsAdmins
{
    #[Override]
    public function setAsAdmin(User $user): void
    {
        $user->is_admin = true;
        $user->save();
    }

    #[Override]
    public function revokeAdmin(User $user): void
    {
        $user->is_admin = false;
        $user->save();
    }
}
