<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\TransactionStatuses;
use Livewire\Attributes\Computed;

trait WithTransactionStatusesProperty
{
    #[Computed(cache: true, key: 'transaction-statuses')]
    public function transactionStatuses()
    {
        return TransactionStatuses::cases();
    }
}
