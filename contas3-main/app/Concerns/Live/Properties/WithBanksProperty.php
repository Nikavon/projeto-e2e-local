<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\Banks;
use Livewire\Attributes\Computed;

trait WithBanksProperty
{
    #[Computed(cache: true, key: 'banks')]
    public function banks()
    {
        return Banks::cases();
    }
}
