<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\TransactionTypes;
use Livewire\Attributes\Computed;

trait WithTransactionTypesProperty
{
    #[Computed(cache: true, key: 'transaction-types')]
    public function transactionTypes()
    {
        return TransactionTypes::cases();
    }
}
