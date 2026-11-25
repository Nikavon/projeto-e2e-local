<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Models\User;
use Livewire\Attributes\Computed;

trait WithUsersProperty
{
    #[Computed(cache: true, key: 'users')]
    public function users()
    {
        return User::all();
    }
}
