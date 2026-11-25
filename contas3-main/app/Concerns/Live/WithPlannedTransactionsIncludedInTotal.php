<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use Livewire\Attributes\Session;

trait WithPlannedTransactionsIncludedInTotal
{
    #[Session(key: 'planned_transactions_included_in_total')]
    public $planned_transactions_included_in_total = false;
}
