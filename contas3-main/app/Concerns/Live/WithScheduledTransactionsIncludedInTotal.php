<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use Livewire\Attributes\Session;

trait WithScheduledTransactionsIncludedInTotal
{
    #[Session(key: 'scheduled_transactions_included_in_total')]
    public $scheduled_transactions_included_in_total = true;
}
