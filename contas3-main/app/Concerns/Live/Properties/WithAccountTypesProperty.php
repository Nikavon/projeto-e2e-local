<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\AccountTypes;
use Livewire\Attributes\Computed;

trait WithAccountTypesProperty
{
    #[Computed(cache: true, key: 'account-types')]
    public function accountTypes()
    {
        return AccountTypes::cases();
    }
}
