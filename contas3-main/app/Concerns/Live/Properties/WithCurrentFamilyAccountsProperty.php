<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Concerns\Live\WithCurrentFamily;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

trait WithCurrentFamilyAccountsProperty
{
    use WithCurrentFamily;

    #[Computed(persist: true)]
    public function accounts()
    {
        return $this->current_family?->accounts;
    }

    #[On('update-current-family.after')]
    public function updateAccounts(string|int $family_id): void
    {
        unset($this->accounts);
    }
}
